<?php
// ======================================
// CONFIG
// ======================================
$PER_PAGE = 50;

// ======================================
// HELPER
// ======================================
function igProfileUrl(string $u): string {
    return 'https://www.instagram.com/' . rawurlencode($u);
}

// ======================================
// LOAD JSON
// ======================================
$followingJson = json_decode(file_get_contents('following.json'), true);
$followersJson = json_decode(file_get_contents('followers.json'), true);

// ======================================
// BUILD FOLLOWERS LOOKUP (O(n))
// ======================================
$followers = [];
foreach ($followersJson as $item) {
    $u = $item['string_list_data'][0]['value'] ?? null;
    if ($u) {
        $followers[strtolower($u)] = true;
    }
}

// ======================================
// AJAX HANDLER
// ======================================
if (isset($_GET['ajax'])) {

    $q      = strtolower(trim($_GET['q'] ?? ''));
    $status = $_GET['status'] ?? 'all';
    $sort   = $_GET['sort'] ?? 'default';
    $page   = max(1, (int)($_GET['page'] ?? 1));

    $filtered = [];

    foreach ($followingJson['relationships_following'] ?? [] as $item) {
        $u = $item['title'] ?? null;
        if (!$u) continue;

        if ($q && !str_contains(strtolower($u), $q)) continue;

        $followed = isset($followers[strtolower($u)]);
        if ($status === 'yes' && !$followed) continue;
        if ($status === 'no' && $followed) continue;

        $filtered[] = [
            'username' => $u,
            'url'      => igProfileUrl($u),
            'followed' => $followed
        ];
    }

    if ($sort === 'az') {
        usort($filtered, function ($a, $b) {
            return strcasecmp($a['username'], $b['username']);
        });
    } elseif ($sort === 'za') {
        usort($filtered, function ($a, $b) {
            return strcasecmp($b['username'], $a['username']);
        });
    }

    $total      = count($filtered);
    $totalPages = max(1, ceil($total / $PER_PAGE));
    $offset     = ($page - 1) * $PER_PAGE;
    $rows       = array_slice($filtered, $offset, $PER_PAGE);

    header('Content-Type: application/json');
    echo json_encode([
        'rows'        => $rows,
        'page'        => $page,
        'totalPages' => $totalPages,
        'perPage'    => $PER_PAGE
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instagram Follow Checker</title>

<style>
:root{
    --bg:#f3f4f6;
    --card:#fff;
    --text:#111827;
    --muted:#6b7280;
    --primary:#111827;
    --yes:#16a34a;
    --no:#dc2626;
    --border:#e5e7eb;
}
*{box-sizing:border-box}
body{
    margin:0;
    font-family:system-ui;
    background:var(--bg);
    color:var(--text);
}
.container{
    max-width:960px;
    margin:auto;
    padding:14px;
}
h1{
    font-size:2rem;
    margin-bottom:12px;
    text-align: center;
}
.card{
    background:var(--card);
    border-radius:14px;
    box-shadow:0 6px 20px rgba(0,0,0,.06);
    overflow:hidden;
}

/* CONTROLS */
.controls{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    padding:12px;
    border-bottom:1px solid var(--border);
}
.controls input,
.controls select{
    flex:1;
    min-width:140px;
    padding:10px 12px;
    border-radius:10px;
    border:1px solid var(--border);
    font-size:.9rem;
}

/* FILTER */
.filter{
    display:flex;
    gap:6px;
    padding:10px 12px;
    border-bottom:1px solid var(--border);
}
.filter a{
    flex:1;
    text-align:center;
    padding:8px 0;
    border-radius:999px;
    border:1px solid var(--border);
    font-size:.8rem;
    text-decoration:none;
    color:var(--text);
}
.filter a.active{
    background:var(--primary);
    color:#fff;
}

/* TABLE */
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse}
thead{background:var(--primary);color:#fff}
th,td{
    padding:12px;
    border-bottom:1px solid var(--border);
    font-size:.9rem;
}
th{
    font-size:.75rem;
    text-transform:uppercase;
}
td a{
    color:#2563eb;
    font-weight:500;
    text-decoration:none;
}

/* BADGE */
.badge{
    padding:4px 10px;
    border-radius:999px;
    font-size:.7rem;
    font-weight:600;
}
.yes{background:rgba(22,163,74,.12);color:var(--yes)}
.no{background:rgba(220,38,38,.12);color:var(--no)}

/* PAGINATION */
.pagination{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    margin-top:12px;
    padding:12px 16px;
    flex-wrap:wrap;
}
.pagination a{
    min-width:44px;
    height:44px;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:0 14px;
    border-radius:12px;
    font-weight:600;
    white-space:nowrap;
    text-decoration:none;
    color:var(--text);
    background:#fff;
    border:1px solid var(--border);
}
.pagination a:hover{
    background:#f3f4f6;
}
.pagination a.active{
    background:var(--primary);
    color:#fff;
    border-color:var(--primary);
}
.pagination a.disabled{
    background:#f9fafb;
    color:#9ca3af;
    border-color:#e5e7eb;
    cursor:not-allowed;
    pointer-events:none;
}
.pagination span{
    padding:0 12px;
    font-size:.85rem;
    color:#374151;
    white-space:nowrap;
}

/* TOP */
#toTop{
    position:fixed;
    right:16px;
    bottom:16px;
    width:48px;
    height:48px;
    border-radius:50%;
    border:none;
    background:var(--primary);
    color:#fff;
    font-size:1.2rem;
    font-weight:700;
    cursor:pointer;
    display:none;
    box-shadow:0 8px 20px rgba(0,0,0,.2);
    transition:opacity .3s, transform .3s;
    z-index:999;
}

#toTop:hover{
    transform:translateY(-4px);
}

#toTop.show{
    display:block;
    opacity:1;
}

@media (max-width:640px){
    h1{
        font-size:1.2rem;
        margin-bottom:12px;
        text-align: center;
    }

    .filter{
        display:grid;
        grid-template-columns:1fr 1fr 1fr;
        gap:6px;
        padding:10px;
        background:#f9fafb;
    }

    .filter a{
        padding:10px 0;
        font-size:.75rem;
        border-radius:8px;
        border:1px solid var(--border);
        background:#fff;
        font-weight:600;
    }

    .filter a.active{
        background:var(--primary);
        color:#fff;
        border-color:var(--primary);
        box-shadow:0 2px 6px rgba(0,0,0,.15);
    }

    thead{display:none}

    tbody tr{
        display:block;
        padding:12px;
        border-bottom:1px solid var(--border);
    }

    tbody td{
        display:flex;
        justify-content:space-between;
        padding:6px 0;
        border:none;
    }

    tbody td::before{
        content:attr(data-label);
        font-size:.75rem;
        color:var(--muted);
    }

    .pagination{
        gap:8px;
        padding:10px;
    }

    .pagination span{
        order:-1;
        width:100%;
        text-align:center;
        font-size:.8rem;
        color:#6b7280;
    }

    .pagination a{
        flex:1;
        height:42px;
        padding:0;
        border-radius:10px;
    }
}
</style>
</head>
<body>

<div class="container">
<h1>INSTAGRAM FOLLOW CHECKER</h1>

<div class="card">

<div class="controls">
    <input id="search" placeholder="Cari username..." autocomplete="off">
    <select id="sort">
        <option value="default">Default</option>
        <option value="az">A – Z</option>
        <option value="za">Z – A</option>
    </select>
</div>

<div class="filter">
    <a href="#" data-status="all" class="active">All</a>
    <a href="#" data-status="yes">Followed</a>
    <a href="#" data-status="no">Not Followed</a>
</div>

<div class="table-wrap">
<table>
<thead>
<tr><th>No</th><th>Username</th><th>Status</th></tr>
</thead>
<tbody></tbody>
</table>
</div>

<div class="pagination"></div>

</div>
</div>
<button id="toTop" aria-label="Kembali ke atas">↑</button>
<script>
let page = 1, status = 'all', sort = 'default', timer;

function loadData(p){
    page = p || 1;
    const q = document.getElementById('search').value;

    fetch(`?ajax=1&q=${encodeURIComponent(q)}&page=${page}&status=${status}&sort=${sort}`)
    .then(r => r.json())
    .then(res => {
        const tbody = document.querySelector('tbody');
        tbody.innerHTML = '';

        if(!res.rows.length){
            tbody.innerHTML = '<tr><td colspan="3">Tidak ada data</td></tr>';
            return;
        }

        res.rows.forEach((r,i) => {
            tbody.insertAdjacentHTML('beforeend', `
                <tr>
                    <td data-label="No">${((res.page-1)*res.perPage)+i+1}</td>
                    <td data-label="Username">
                        <a href="${r.url}" target="_blank">${r.username}</a>
                    </td>
                    <td data-label="Status">
                        <span class="badge ${r.followed?'yes':'no'}">
                            ${r.followed?'Followed Back':'Not Followed Back'}
                        </span>
                    </td>
                </tr>
            `);
        });

        renderPagination(res);
    });
}

function renderPagination(res){
    const pag = document.querySelector('.pagination');
    pag.innerHTML = '';

    const start = ((res.page - 1) * res.perPage) + 1;
    const end = res.page === res.totalPages
        ? start + res.rows.length - 1
        : res.page * res.perPage;

    pag.insertAdjacentHTML('beforeend',
        res.page > 1
        ? `<a href="#" onclick="loadData(${res.page - 1});return false;">‹ Prev</a>`
        : `<a class="disabled">‹ Prev</a>`
    );

    pag.insertAdjacentHTML('beforeend',
        `<span>${start} - ${end} ditampilkan</span>`
    );

    pag.insertAdjacentHTML('beforeend',
        res.page < res.totalPages
        ? `<a href="#" onclick="loadData(${res.page + 1});return false;">Next ›</a>`
        : `<a class="disabled">Next ›</a>`
    );
}

/* EVENT LISTENER */
document.getElementById('search').addEventListener('input',function(){
    clearTimeout(timer);
    timer = setTimeout(() => loadData(1), 300);
});

document.getElementById('sort').addEventListener('change',e=>{
    sort = e.target.value;
    loadData(1);
});

document.querySelectorAll('.filter a').forEach(a=>{
    a.addEventListener('click',e=>{
        e.preventDefault();
        document.querySelectorAll('.filter a').forEach(x=>x.classList.remove('active'));
        a.classList.add('active');
        status = a.dataset.status;
        loadData(1);
    });
});

const toTop = document.getElementById('toTop');

if(toTop){
    window.addEventListener('scroll',()=>{
        toTop.classList.toggle('show', window.scrollY > 300);
    });

    toTop.addEventListener('click',()=>{
        window.scrollTo({ top:0, behavior:'smooth' });
    });
}

loadData(1);
</script>

</body>
</html>
