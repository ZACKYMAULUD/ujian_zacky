<?php
session_start();
require 'koneksi.php';

// Cek login & role siswa
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    header('Location: index.php');
    exit;
}

$nama_user = $_SESSION['nama_lengkap'] ?? 'Siswa';

if (!isset($_SESSION['exam_questions'])) {
    $q = mysqli_query($conn, "SELECT id FROM soal ORDER BY RAND() LIMIT 10");
    $ids = [];
    while ($r = mysqli_fetch_assoc($q)) $ids[] = (int)$r['id'];
    if (count($ids) === 0) {
        die("Tidak ada soal. Hubungi guru.");
    }
    $_SESSION['exam_questions'] = $ids;
    $_SESSION['exam_answers'] = [];
    $_SESSION['exam_flag'] = [];
    $_SESSION['exam_start'] = time();
    $_SESSION['exam_duration'] = 10 * 60;
}

$elapsed = time() - $_SESSION['exam_start'];
$left = $_SESSION['exam_duration'] - $elapsed;
if ($left <= 0) {
    header('Location: selesai_ujian.php');
    exit;
}

$questions = $_SESSION['exam_questions'];
$total = count($questions);

$idx = isset($_GET['q']) ? max(1,intval($_GET['q'])) : 1;
if ($idx > $total) $idx = $total;
$curr_qid = $questions[$idx-1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_qid = intval($_POST['qid'] ?? 0);
    $answer = isset($_POST['answer']) ? strtoupper(trim($_POST['answer'])) : '';
    $flag = isset($_POST['flag']) && $_POST['flag']=='1' ? true : false;

    if ($posted_qid) {
        if ($answer !== '') $_SESSION['exam_answers'][$posted_qid] = $answer;
        else unset($_SESSION['exam_answers'][$posted_qid]);
        if ($flag) $_SESSION['exam_flag'][$posted_qid] = true;
        else unset($_SESSION['exam_flag'][$posted_qid]);
    }

    if (isset($_POST['prev'])) $idx = max(1, $idx-1);
    elseif (isset($_POST['next'])) $idx = min($total, $idx+1);
    elseif (isset($_POST['finish'])) {
        header('Location: selesai_ujian.php');
        exit;
    }
    header('Location: mulai_ujian.php?q='.$idx);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT * FROM soal WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $curr_qid);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$soal = mysqli_fetch_assoc($res);

$selected = $_SESSION['exam_answers'][$curr_qid] ?? '';
$flagged = !empty($_SESSION['exam_flag'][$curr_qid]);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Ujian - Soal <?= $idx ?></title>
<style>
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #fff;
    margin: 0; padding: 0;
    color: #000;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
  }
  .topbar {
    background-color: #f0f0f0;
    padding: 15px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 700;
    font-size: 1.2rem;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  }
  .topbar .brand { font-size: 1.4rem; color: #0d47a1; }
  .topbar .user { font-size: 1rem; font-weight: 600; color: #0d47a1; opacity: 0.9; }
  .topbar .timer {
    background: #e3f2fd;
    color: #0d47a1;
    padding: 8px 18px;
    border-radius: 10px;
    font-weight: 700;
    font-family: 'Courier New', Courier, monospace;
    letter-spacing: 1.5px;
    min-width: 75px;
    text-align: center;
    box-shadow: 0 0 10px #90caf9aa;
  }
  .container {
    flex: 1;
    max-width: 720px;
    margin: 40px auto 60px;
    background: #fafafa;
    padding: 30px 40px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    color: #000;
  }
  h3 {
    margin-top: 0;
    margin-bottom: 25px;
    font-weight: 700;
    text-align: center;
    font-size: 1.8rem;
  }
  .question-text {
    font-size: 1.25rem;
    margin-bottom: 35px;
    line-height: 1.6;
    user-select: text;
  }
  form#answerForm label {
    display: block;
    margin-bottom: 18px;
    cursor: pointer;
    font-size: 1.1rem;
    padding-left: 40px;
    position: relative;
    user-select: none;
    color: #000;
    transition: color 0.25s ease;
  }
  form#answerForm label input[type="radio"] {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    width: 18px;
    height: 18px;
    accent-color: #2196f3;
  }
  form#answerForm label:hover { color: #1976d2; }
  form#answerForm input[type="radio"]:checked + span {
    font-weight: 700;
    color: #1976d2;
    text-shadow: 0 0 5px #1976d2aa;
  }
  #flag {
    margin-right: 8px;
    transform: translateY(3px);
    cursor: pointer;
    width: 18px;
    height: 18px;
    accent-color: #2196f3;
  }
  label[for="flag"] { cursor: pointer; font-size: 1.05rem; color: #000; user-select: none; }
  .flag-container { margin: 30px 0 40px; font-size: 1.1rem; }
  .nav { display: flex; justify-content: space-between; gap: 15px; flex-wrap: wrap; }
  .btn {
    flex: 1;
    background: #e3f2fd;
    border: none;
    padding: 15px 0;
    border-radius: 10px;
    font-weight: 700;
    font-size: 1.15rem;
    cursor: pointer;
    transition: background 0.3s ease, color 0.3s ease;
    color: #0d47a1;
    user-select: none;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
  }
  .btn:hover:not(:disabled) { background: #bbdefb; color: #0d47a1; box-shadow: 0 4px 15px #90caf9; }
  .btn-primary { background: #2196f3; color: #fff; }
  .btn-primary:hover:not(:disabled) { background: #1976d2; }
  .btn-danger { background: #e53935; color: white; box-shadow: 0 3px 10px #a32c27; }
  .btn-danger:hover:not(:disabled) { background: #ab2d2a; }
  .btn:disabled { background: #eee; color: #aaa; cursor: default; }
  .numbers {
    margin-top: 45px;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    justify-content: center;
    max-width: 720px;
    margin-left: auto;
    margin-right: auto;
    user-select: none;
  }
  .num {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    width: 40px; height: 40px;
    border-radius: 50%;
    background: #ddd;
    color: #0d47a1;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 1px 5px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    user-select: none;
    cursor: pointer;
  }
  .num:hover { background: #bbdefb; color: #0d47a1; box-shadow: 0 0 10px #90caf9fcc; }
  .num.answered { background: #4caf50; color: white; box-shadow: 0 0 8px #4caf5077; }
  /* Full kuning untuk flagged */
  .num.flagged {
    background-color: #ffeb3b;
    color: #0d47a1;
    font-weight: 900;
    box-shadow: 0 0 8px #fdd835;
  }
  .num.flagged.current {
    background-color: #fbc02d;
    box-shadow: 0 0 12px #f9a825;
  }
  .num.current {
    border: 3px solid #2196f3;
    background: #2196f3;
    color: white;
    font-weight: 900;
    text-shadow: 0 0 10px #1976d2cc;
  }
</style>
</head>
<body>

<div class="topbar">
  <div class="brand">Ujian Online</div>
  <div class="user">User: <?= htmlspecialchars($nama_user) ?></div>
  <div class="timer" id="timer">--:--</div>
</div>

<div class="container">
  <h3>Soal <?= $idx ?> / <?= $total ?></h3>
  <div class="question-text"><?= nl2br(htmlspecialchars($soal['pertanyaan'])) ?></div>

  <form method="post" id="answerForm">
    <input type="hidden" name="qid" value="<?= $curr_qid ?>">
    <?php
    $opts = ['A'=>'opsi_a','B'=>'opsi_b','C'=>'opsi_c','D'=>'opsi_d'];
    foreach ($opts as $key=>$col): ?>
      <label>
        <input type="radio" name="answer" value="<?= $key ?>" <?= $selected === $key ? 'checked' : '' ?>>
        <span><?= htmlspecialchars($soal[$col]) ?></span>
      </label>
    <?php endforeach; ?>

    <div class="flag-container">
      <label>
        <input type="checkbox" id="flag" name="flag" value="1" <?= $flagged ? 'checked' : '' ?>> Ragu-ragu
      </label>
    </div>

    <div class="nav">
      <?php if ($idx > 1): ?>
        <button name="prev" class="btn">Sebelumnya</button>
      <?php endif; ?>
      <?php if ($idx < $total): ?>
        <button name="next" class="btn btn-primary">Selanjutnya</button>
      <?php else: ?>
        <button name="finish" class="btn btn-danger">Selesai & Kirim</button>
      <?php endif; ?>
    </div>
  </form>

  <div class="numbers" aria-label="Navigasi nomor soal" role="navigation">
    <?php foreach ($questions as $i => $qid):
      $num = $i + 1;
      $cls = 'num';
      if (isset($_SESSION['exam_answers'][$qid])) $cls .= ' answered';
      if (!empty($_SESSION['exam_flag'][$qid])) $cls .= ' flagged';
      if ($num === $idx) $cls .= ' current';
    ?>
      <a class="<?= $cls ?>" href="mulai_ujian.php?q=<?= $num ?>" aria-current="<?= $num === $idx ? 'true' : 'false' ?>"><?= $num ?></a>
    <?php endforeach; ?>
  </div>

  <form method="post" onsubmit="return confirm('Kirim semua jawaban dan akhiri ujian?')" style="margin-top:30px;">
    <button name="finish" class="btn btn-danger" style="width:100%;">Kirim & Selesai</button>
  </form>
</div>

<script>
let left = <?= $left ?>;
const timerElem = document.getElementById('timer');

function tick() {
  if (left <= 0) {
    location.href = 'selesai_ujian.php';
    return;
  }
  let m = Math.floor(left / 60), s = left % 60;
  timerElem.innerText = `${m}:${s < 10 ? '0'+s : s}`;
  left--;
  setTimeout(tick, 1000);
}
tick();
</script>

</body>
</html>
