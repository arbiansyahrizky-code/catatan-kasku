<?php
declare(strict_types=1);

/**
 * Kumpulan Query Terpusat (PDO Prepared Statements)
 * Semua perhitungan saldo dan total menggunakan presisi integer-sen
 * agar bebas dari error pembulatan floating-point.
 */

function get_accounts(bool $activeOnly = false): array
{
    $sql = 'SELECT * FROM accounts';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    return db()->query($sql)->fetchAll();
}

function get_accounts_with_balances(bool $activeOnly = false): array
{
    $where = $activeOnly ? 'WHERE a.is_active = 1' : '';
    $sql = "
        SELECT
            a.*,
            COALESCE(SUM(CASE WHEN t.type = 'income' THEN t.amount ELSE 0 END), 0) AS total_income,
            COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount ELSE 0 END), 0) AS total_expense,
            COUNT(t.id) AS tx_count
        FROM accounts a
        LEFT JOIN transactions t ON t.account_id = a.id
        {$where}
        GROUP BY a.id
        ORDER BY a.sort_order ASC, a.id ASC
    ";

    $rows = db()->query($sql)->fetchAll();
    foreach ($rows as &$row) {
        $initCents = db_decimal_to_cents($row['initial_balance']);
        $incCents = db_decimal_to_cents($row['total_income']);
        $expCents = db_decimal_to_cents($row['total_expense']);
        $row['initial_balance_cents'] = $initCents;
        $row['total_income_cents'] = $incCents;
        $row['total_expense_cents'] = $expCents;
        $row['current_balance_cents'] = $initCents + $incCents - $expCents;
    }
    unset($row);

    return $rows;
}

function get_categories(?int $accountId = null, ?string $type = null, bool $includeTransfer = true): array
{
    $clauses = [];
    $params = [];

    if ($accountId !== null && $accountId > 0) {
        $clauses[] = 'c.account_id = :account_id';
        $params[':account_id'] = $accountId;
    }
    if ($type === 'income' || $type === 'expense') {
        $clauses[] = 'c.type = :type';
        $params[':type'] = $type;
    }
    if (!$includeTransfer) {
        $clauses[] = 'c.is_transfer = 0';
    }

    $where = $clauses ? ('WHERE ' . implode(' AND ', $clauses)) : '';
    $sql = "
        SELECT c.*, a.bank_code, a.bank_name
        FROM categories c
        JOIN accounts a ON a.id = c.account_id
        {$where}
        ORDER BY a.sort_order ASC, c.type ASC, c.sort_order ASC, c.name ASC
    ";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_categories_map_for_js(bool $includeTransferIncome = false): array
{
    $cats = get_categories(null, null, true);
    $map = [];
    foreach ($cats as $cat) {
        // Kategori "Transfer Masuk" hanya dibuat otomatis oleh form Transfer Antar Rekening
        if (!$includeTransferIncome && (int) $cat['is_transfer'] === 1 && $cat['type'] === 'income') {
            continue;
        }
        $aid = (string) $cat['account_id'];
        $t = $cat['type'];
        $map[$aid][$t][] = [
            'id' => (int) $cat['id'],
            'name' => $cat['name'],
            'slug' => $cat['slug'],
            'is_transfer' => (int) $cat['is_transfer'],
        ];
    }
    return $map;
}

/**
 * Membangun klausa WHERE dan parameter PDO untuk filter transaksi.
 * Mengembalikan ['where' => string, 'params' => array].
 */
function build_transaction_filters(array $input): array
{
    $clauses = [];
    $params = [];

    $dateFrom = trim((string) ($input['date_from'] ?? ''));
    if (is_valid_date($dateFrom)) {
        $clauses[] = 't.transaction_date >= :date_from';
        $params[':date_from'] = $dateFrom;
    }

    $dateTo = trim((string) ($input['date_to'] ?? ''));
    if (is_valid_date($dateTo)) {
        $clauses[] = 't.transaction_date <= :date_to';
        $params[':date_to'] = $dateTo;
    }

    $accountFilter = trim((string) ($input['account'] ?? ''));
    if ($accountFilter !== '' && $accountFilter !== 'all') {
        if (ctype_digit($accountFilter)) {
            $clauses[] = 't.account_id = :account_id';
            $params[':account_id'] = (int) $accountFilter;
        } else {
            $clauses[] = 'a.bank_code = :bank_code';
            $params[':bank_code'] = strtoupper($accountFilter);
        }
    }

    $typeFilter = trim((string) ($input['type'] ?? ''));
    if ($typeFilter === 'income' || $typeFilter === 'expense') {
        $clauses[] = 't.type = :type';
        $params[':type'] = $typeFilter;
    }

    $categoryId = trim((string) ($input['category_id'] ?? ''));
    if ($categoryId !== '' && ctype_digit($categoryId) && (int) $categoryId > 0) {
        $clauses[] = 't.category_id = :category_id';
        $params[':category_id'] = (int) $categoryId;
    }

    $excludeTransfers = (string) ($input['include_transfers'] ?? '1') === '0';
    if ($excludeTransfers) {
        $clauses[] = 'c.is_transfer = 0';
    }

    $keyword = trim((string) ($input['q'] ?? ''));
    if ($keyword !== '') {
        $like = '%' . $keyword . '%';
        $op = sql_like_op();
        $clauses[] = "(t.description {$op} :q1 OR COALESCE(t.reference_no, '') {$op} :q2 OR c.name {$op} :q3 OR a.bank_name {$op} :q4)";
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
    }

    return [
        'where' => $clauses ? ('WHERE ' . implode(' AND ', $clauses)) : '',
        'params' => $params,
    ];
}

function query_transactions(array $filters, ?int $limit = null, int $offset = 0): array
{
    $built = build_transaction_filters($filters);
    $sql = "
        SELECT
            t.*,
            a.bank_code,
            a.bank_name,
            a.color_hex,
            c.name AS category_name,
            c.slug AS category_slug,
            c.is_transfer,
            u.name AS user_name,
            cp.bank_code AS counterparty_bank_code,
            cp.bank_name AS counterparty_bank_name
        FROM transactions t
        JOIN accounts a ON a.id = t.account_id
        JOIN categories c ON c.id = t.category_id
        JOIN users u ON u.id = t.user_id
        LEFT JOIN accounts cp ON cp.id = t.counterparty_account_id
        {$built['where']}
        ORDER BY t.transaction_date DESC, COALESCE(t.transaction_time, '00:00:00') DESC, t.id DESC
    ";

    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
    }

    $stmt = db()->prepare($sql);
    $stmt->execute($built['params']);
    return $stmt->fetchAll();
}

function summarize_transactions(array $filters): array
{
    $built = build_transaction_filters($filters);
    $sql = "
        SELECT
            COUNT(*) AS total_rows,
            COALESCE(SUM(CASE WHEN t.type = 'income' THEN t.amount ELSE 0 END), 0) AS total_income,
            COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount ELSE 0 END), 0) AS total_expense,
            COALESCE(SUM(CASE WHEN t.type = 'income' AND c.is_transfer = 0 THEN t.amount ELSE 0 END), 0) AS real_income,
            COALESCE(SUM(CASE WHEN t.type = 'expense' AND c.is_transfer = 0 THEN t.amount ELSE 0 END), 0) AS real_expense
        FROM transactions t
        JOIN accounts a ON a.id = t.account_id
        JOIN categories c ON c.id = t.category_id
        {$built['where']}
    ";
    $stmt = db()->prepare($sql);
    $stmt->execute($built['params']);
    $row = $stmt->fetch() ?: [];

    $incCents = db_decimal_to_cents($row['total_income'] ?? 0);
    $expCents = db_decimal_to_cents($row['total_expense'] ?? 0);
    $realIncCents = db_decimal_to_cents($row['real_income'] ?? 0);
    $realExpCents = db_decimal_to_cents($row['real_expense'] ?? 0);

    return [
        'total_rows' => (int) ($row['total_rows'] ?? 0),
        'total_income_cents' => $incCents,
        'total_expense_cents' => $expCents,
        'net_cents' => $incCents - $expCents,
        'real_income_cents' => $realIncCents,
        'real_expense_cents' => $realExpCents,
        'real_net_cents' => $realIncCents - $realExpCents,
    ];
}

/**
 * Ringkasan bulan berjalan per bank (tanpa transfer internal agar akurat).
 */
function get_monthly_bank_summary(string $yearMonth): array
{
    $start = $yearMonth . '-01';
    $end = (new DateTimeImmutable($start, new DateTimeZone('Asia/Jakarta')))->format('Y-m-t');

    $sql = "
        SELECT
            a.id,
            a.bank_code,
            a.bank_name,
            COALESCE(SUM(CASE WHEN t.type = 'income' AND c.is_transfer = 0 THEN t.amount ELSE 0 END), 0) AS income_real,
            COALESCE(SUM(CASE WHEN t.type = 'expense' AND c.is_transfer = 0 THEN t.amount ELSE 0 END), 0) AS expense_real,
            COALESCE(SUM(CASE WHEN t.type = 'income' AND c.is_transfer = 1 THEN t.amount ELSE 0 END), 0) AS transfer_in,
            COALESCE(SUM(CASE WHEN t.type = 'expense' AND c.is_transfer = 1 THEN t.amount ELSE 0 END), 0) AS transfer_out
        FROM accounts a
        LEFT JOIN transactions t
            ON t.account_id = a.id
           AND t.transaction_date BETWEEN :start AND :end
        LEFT JOIN categories c ON c.id = t.category_id
        GROUP BY a.id, a.bank_code, a.bank_name
        ORDER BY a.sort_order ASC, a.id ASC
    ";
    $stmt = db()->prepare($sql);
    $stmt->execute([':start' => $start, ':end' => $end]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$r) {
        $r['income_cents'] = db_decimal_to_cents($r['income_real']);
        $r['expense_cents'] = db_decimal_to_cents($r['expense_real']);
        $r['transfer_in_cents'] = db_decimal_to_cents($r['transfer_in']);
        $r['transfer_out_cents'] = db_decimal_to_cents($r['transfer_out']);
    }
    unset($r);
    return $rows;
}

/**
 * Tren bulanan (12 bulan terakhir atau tahun tertentu) untuk Chart.js.
 * Transfer internal dikecualikan agar tren pemasukan & pengeluaran murni.
 */
function get_yearly_monthly_trend(int $year): array
{
    $monthExpr = sql_month('t.transaction_date');
    $yearExpr = sql_year('t.transaction_date');
    $sql = "
        SELECT
            {$monthExpr} AS m,
            COALESCE(SUM(CASE WHEN t.type = 'income' AND c.is_transfer = 0 THEN t.amount ELSE 0 END), 0) AS income_amt,
            COALESCE(SUM(CASE WHEN t.type = 'expense' AND c.is_transfer = 0 THEN t.amount ELSE 0 END), 0) AS expense_amt
        FROM transactions t
        JOIN categories c ON c.id = t.category_id
        WHERE {$yearExpr} = :year
        GROUP BY {$monthExpr}
    ";
    $stmt = db()->prepare($sql);
    $stmt->execute([':year' => $year]);
    $rows = $stmt->fetchAll();

    $byMonth = [];
    for ($m = 1; $m <= 12; $m++) {
        $byMonth[$m] = ['income' => 0, 'expense' => 0];
    }
    foreach ($rows as $row) {
        $m = (int) $row['m'];
        $byMonth[$m] = [
            'income' => db_decimal_to_cents($row['income_amt']),
            'expense' => db_decimal_to_cents($row['expense_amt']),
        ];
    }

    $labels = [];
    $incomes = [];
    $expenses = [];
    $monthsShort = indo_months_short();
    for ($m = 1; $m <= 12; $m++) {
        $labels[] = $monthsShort[$m];
        $incomes[] = cents_to_float($byMonth[$m]['income']);
        $expenses[] = cents_to_float($byMonth[$m]['expense']);
    }

    return [
        'labels' => $labels,
        'incomes' => $incomes,
        'expenses' => $expenses,
    ];
}

/**
 * Rekap khusus pemasukan: Pencairan Dana SIPLah (BRI), Gaji (BRI), Gaji Sertifikasi (BTN)
 * per bulan pada tahun terpilih.
 */
function get_special_income_recap(int $year): array
{
    $monthExpr = sql_month('t.transaction_date');
    $yearExpr = sql_year('t.transaction_date');
    $sql = "
        SELECT
            {$monthExpr} AS m,
            c.slug,
            COALESCE(SUM(t.amount), 0) AS total_amount,
            COUNT(t.id) AS total_tx
        FROM transactions t
        JOIN categories c ON c.id = t.category_id
        WHERE {$yearExpr} = :year
          AND t.type = 'income'
          AND c.slug IN ('siplah', 'gaji_bri', 'sertifikasi_btn')
        GROUP BY {$monthExpr}, c.slug
    ";
    $stmt = db()->prepare($sql);
    $stmt->execute([':year' => $year]);
    $rows = $stmt->fetchAll();

    $months = [];
    $totals = [
        'siplah' => 0,
        'gaji_bri' => 0,
        'sertifikasi_btn' => 0,
        'grand_total' => 0,
    ];
    for ($m = 1; $m <= 12; $m++) {
        $months[$m] = [
            'siplah' => 0,
            'gaji_bri' => 0,
            'sertifikasi_btn' => 0,
            'row_total' => 0,
            'count_siplah' => 0,
            'count_gaji_bri' => 0,
            'count_sertifikasi_btn' => 0,
        ];
    }

    foreach ($rows as $row) {
        $m = (int) $row['m'];
        $slug = $row['slug'];
        $cents = db_decimal_to_cents($row['total_amount']);
        $cnt = (int) $row['total_tx'];
        $months[$m][$slug] = $cents;
        $months[$m]['count_' . $slug] = $cnt;
        $months[$m]['row_total'] += $cents;
        $totals[$slug] += $cents;
        $totals['grand_total'] += $cents;
    }

    return [
        'year' => $year,
        'months' => $months,
        'totals' => $totals,
    ];
}

function get_available_years(): array
{
    $currentYear = (int) now_wib('Y');
    $yearExpr = sql_year('transaction_date');
    $stmt = db()->query("SELECT DISTINCT {$yearExpr} AS y FROM transactions ORDER BY y DESC");
    $years = array_map(static fn ($r) => (int) $r['y'], $stmt->fetchAll());
    if (!in_array($currentYear, $years, true)) {
        $years[] = $currentYear;
    }
    rsort($years);
    return $years;
}

