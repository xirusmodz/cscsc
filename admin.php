<?php
session_start();
include "db.php";

/* ================= LOGIN ================= */
if(isset($_POST['login'])){
    if($_POST['password']=="xirusfamily977"){
        $_SESSION['admin']=true;
        header("Location: admin.php");exit;
    }else{
        $err="ACCESS DENIED";
    }
}

/* ================= LOGOUT ================= */
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: admin.php");exit;
}

/* ================= CREATE VIP KEY ================= */
if(isset($_POST['create_vip']) && isset($_SESSION['admin'])){
    $days=(int)$_POST['days'];
    if($days<=0)$days=1;

    $custom=trim($_POST['custom']);
    if($custom!=""){
        $key=$custom;
    }else{
        $key="XIRUS-".strtoupper(bin2hex(random_bytes(3)));
    }

    $expiry=date("Y-m-d H:i:s",strtotime("+$days days"));
    mysqli_query($conn,"INSERT INTO vip_keys(key_code,days,expiry) VALUES('$key','$days','$expiry')");
    $_SESSION['msg']="VIP KEY CREATED";
    header("Location: admin.php");exit;
}

/* ================= DELETE VIP ================= */
if(isset($_GET['del_vip']) && isset($_SESSION['admin'])){
    $id=(int)$_GET['del_vip'];
    mysqli_query($conn,"DELETE FROM vip_keys WHERE id=$id");
    header("Location: admin.php");exit;
}

/* ================= DELETE ALL VIP ================= */
if(isset($_POST['del_all_vip'])){
    mysqli_query($conn,"DELETE FROM vip_keys");
    header("Location: admin.php");exit;
}

/* ================= DELETE RANDOM SELECTED ================= */
if(isset($_POST['del_selected'])){
    if(!empty($_POST['ids'])){
        $ids=implode(",",array_map('intval',$_POST['ids']));
        mysqli_query($conn,"DELETE FROM random_keys WHERE id IN($ids)");
    }
    header("Location: admin.php");exit;
}

/* ================= DELETE ALL RANDOM ================= */
if(isset($_POST['del_all_random'])){
    mysqli_query($conn,"DELETE FROM random_keys");
    header("Location: admin.php");exit;
}

/* ================= DOWNLOAD ================= */
if(isset($_GET['download'])){
    header("Content-Type:text/plain");
    header("Content-Disposition:attachment; filename=".$_GET['download'].".txt");

    if($_GET['download']=="vip"){
        $q=mysqli_query($conn,"SELECT key_code FROM vip_keys");
        while($r=mysqli_fetch_assoc($q)) echo $r['key_code']."\n";
    }
    if($_GET['download']=="random"){
        $q=mysqli_query($conn,"SELECT rkey FROM random_keys");
        while($r=mysqli_fetch_assoc($q)) echo $r['rkey']."\n";
    }
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>XIRUS MODZ ADMIN</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&display=swap" rel="stylesheet">
<style>
body{
margin:0;background:#05000f;font-family:Orbitron;color:#fff;padding:20px}
h1{text-align:center;color:#00f2ff;text-shadow:0 0 15px #00f2ff}
.card{
background:#0b0018;padding:20px;border-radius:20px;
box-shadow:0 0 30px rgba(161,0,255,.4);margin-bottom:30px}
input,button{
width:100%;padding:12px;border:none;border-radius:10px;
font-family:Orbitron;margin-bottom:10px}
button{background:linear-gradient(90deg,#a100ff,#ff004c);color:#fff}
table{width:100%;border-collapse:collapse}
th,td{padding:10px;font-size:12px;text-align:center}
th{color:#00f2ff;border-bottom:1px solid #00f2ff}
tr:hover{background:rgba(255,0,255,.1)}
.btn-red{background:#ff1744}
.btn-green{background:#00ff41;color:#000}
.chk{transform:scale(1.3)}
</style>
</head>

<body>

<?php if(!isset($_SESSION['admin'])){ ?>
<div class="card" style="max-width:400px;margin:auto">
<h1>ADMIN LOGIN</h1>
<form method="post">
<input type="password" name="password" placeholder="Admin Password">
<button name="login">LOGIN</button>
</form>
<p style="color:red;text-align:center"><?= $err??"" ?></p>
</div>

<?php } else { ?>

<h1>XIRUS MODZ OWNER PANEL</h1>
<a href="?logout=true" style="color:red">LOGOUT</a>

<!-- CREATE VIP -->
<div class="card">
<h3>CREATE VIP KEY</h3>
<form method="post">
<input name="custom" placeholder="Custom Key (optional)">
<input type="number" name="days" placeholder="Validity Days">
<button name="create_vip">GENERATE</button>
</form>
</div>

<!-- VIP LIST -->
<div class="card">
<h3>VIP KEYS</h3>
<a href="?download=vip">⬇ DOWNLOAD VIP</a>
<form method="post">
<button name="del_all_vip" class="btn-red">DELETE ALL VIP</button>
</form>
<table>
<tr><th>ID</th><th>KEY</th><th>EXPIRES</th><th>ACTION</th></tr>
<?php
$v=mysqli_query($conn,"SELECT * FROM vip_keys ORDER BY id DESC");
while($r=mysqli_fetch_assoc($v)){
$left=floor((strtotime($r['expiry'])-time())/86400);
echo "<tr>
<td>{$r['id']}</td>
<td>{$r['key_code']}</td>
<td>".($left<0?"Expired":$left." Days")."</td>
<td><a href='?del_vip={$r['id']}' style='color:red'>DEL</a></td>
</tr>";
}
?>
</table>
</div>

<!-- RANDOM LIST -->
<div class="card">
<h3>RANDOM KEYS</h3>
<a href="?download=random">⬇ DOWNLOAD RANDOM</a>
<form method="post">
<button name="del_all_random" class="btn-red">DELETE ALL RANDOM</button>
<table>
<tr>
<th></th><th>KEY</th><th>IP</th><th>DEVICE</th><th>TIME</th>
</tr>
<?php
$q=mysqli_query($conn,"SELECT * FROM random_keys ORDER BY id DESC");
while($r=mysqli_fetch_assoc($q)){
echo "<tr>
<td><input class='chk' type='checkbox' name='ids[]' value='{$r['id']}'></td>
<td>{$r['rkey']}</td>
<td>{$r['ip']}</td>
<td>{$r['device']}</td>
<td>{$r['created_at']}</td>
</tr>";
}
?>
</table>
<button name="del_selected" class="btn-green">DELETE SELECTED</button>
</form>
</div>

<?php } ?>
</body>
</html>
