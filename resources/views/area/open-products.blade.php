@include('dashboard.region-dimension-matrix', [
    'report' => $openProducts,
    'matrixId' => 'open-products',
    'tableClass' => 'open-product-table',
    'title' => 'Mapping Order OPEN per Product Name / Layanan',
    'orderQualifier' => ' OPEN',
    'note' => 'Product Name mengikuti kolom layanan BIMA. Rekap memakai Mapping Order OPEN sesuai filter aktif. Order tanpa layanan masuk kolom Layanan belum terisi.',
])
