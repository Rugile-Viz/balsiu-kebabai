<?php
require dirname(__DIR__).'/includes/admin-bootstrap.php';
requireRole();
$pageTitle='Darbuotojų paskyros';
$roles=['STAFF'=>'Darbuotojas','ADMIN'=>'Administratorius'];
$error='';
$post=$_SERVER['REQUEST_METHOD']==='POST';
$editing=$post || isset($_GET['new']) || isset($_GET['id']);
$id=0;
$row=['username'=>'','role'=>'STAFF','is_active'=>1];
try {
    if($post){adminCheckToken();}
    if($post || isset($_GET['id'])){
        $id=$post?cartInteger($_POST['id']??null,0):cartInteger($_GET['id']);
        if(isset($_GET['id']) && cartInteger($_GET['id'])!==$id){
            throw new InvalidArgumentException('Paskyra neatitinka atvertos formos.');
        }
    }
    if($id){
        $row=dbStatement('SELECT username,role,is_active,session_version FROM staff_users WHERE id=?',[$id])->fetch();
        if(!$row){
            $editing=false;
            throw new InvalidArgumentException('Paskyra nerasta. Pasirinkite ją iš sąrašo.');
        }
    }
    if($post){
        $row['username']=adminText($_POST,'username',100,false);
        $row['role']=adminText($_POST,'role',5);
        $row['is_active']=cartInteger($_POST['is_active']??null,0,1);
        $password=$_POST['password']??'';
        if($row['username']===''){throw new InvalidArgumentException('Įrašykite prisijungimo vardą.');}
        if(!isset($roles[$row['role']])){throw new InvalidArgumentException('Pasirinkite paskyros teises.');}
        if(!is_string($password) || str_contains($password,chr(0)) || strlen($password)>72){
            throw new InvalidArgumentException('Slaptažodis per ilgas arba netinkamas. Naudokite iki 72 baitų.');
        }
        if((!$id || $password!=='') && mb_strlen(trim($password),'UTF-8')<12){
            throw new InvalidArgumentException('Slaptažodį turi sudaryti bent 12 simbolių.');
        }
        if($id===$_SESSION['admin_id'] && ($row['role']!=='ADMIN' || !$row['is_active'])){
            throw new InvalidArgumentException('Negalite išjungti savo paskyros ar panaikinti savo administratoriaus teisių.');
        }
        $values=[$row['username'],$row['role'],$row['is_active']];
        if($password!==''){$values[]=password_hash($password,PASSWORD_DEFAULT);}
        if($id){
            $version=cartInteger($_POST['version']??$row['session_version']);
            $sql='UPDATE staff_users SET username=?,role=?,is_active=?,session_version=session_version+1'
                .($password!==''?',password_hash=?':'').' WHERE id=? AND session_version=?';
            if(dbStatement($sql,[...$values,$id,$version])->rowCount()!==1){
                $editing=false;
                throw new InvalidArgumentException('Paskyra jau pakeista. Atverkite ją iš naujo.');
            }
            if($id===$_SESSION['admin_id']){
                $_SESSION['staff_session_version']=$version+1;
                $_SESSION['admin_username']=$row['username'];
            }
        }else{
            dbStatement('INSERT INTO staff_users(username,role,is_active,password_hash) VALUES(?,?,?,?)',$values);
        }
        adminRedirect('staff.php',($id?'Atnaujinta paskyra „':'Sukurta paskyra „').$row['username'].'“.');
    }
}catch(InvalidArgumentException $e){
    $error=$e->getMessage();
}catch(PDOException $e){
    if(($e->errorInfo[1]??0)!==1062){throw $e;}
    $error='Šis prisijungimo vardas užimtas. Pasirinkite kitą.';
}
require dirname(__DIR__).'/includes/header.php';
?>
<main id="main-content" class="container accounts">
<?php if($editing): ?>
 <a href="staff.php">← Darbuotojų paskyros</a>
 <h1><?php echo $id?'Redaguoti paskyrą':'Pridėti darbuotoją'; ?></h1>
<?php else: ?>
 <div class="account-heading"><h1>Darbuotojų paskyros</h1>
 <a class="btn" href="staff.php?new=1">+ Pridėti darbuotoją</a></div>
<?php endif; ?>
<?php if($error): ?><p role="alert" class="error-message"><?php echo escape($error); ?></p><?php endif; ?>
<?php if($editing): ?>
 <form method="post" class="admin-form account-editor">
  <input type="hidden" name="admin_token" value="<?php echo escape(adminToken()); ?>">
  <input type="hidden" name="id" value="<?php echo $id; ?>">
  <?php if($id): ?><input type="hidden" name="version" value="<?php echo (int)$row['session_version']; ?>"><?php endif; ?>
  <label for="username">Prisijungimo vardas</label>
  <input id="username" name="username" autocomplete="off" value="<?php echo escape($row['username']); ?>" maxlength="100" required>
  <label for="password"><?php echo $id?'Naujas slaptažodis (nebūtina)':'Slaptažodis'; ?></label>
  <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" aria-describedby="password-help" <?php echo $id?'':'required'; ?>>
  <small id="password-help"><?php echo $id?'Palikite tuščią, jei slaptažodžio nekeičiate. ':''; ?>Bent 12 simbolių.</small>
  <?php if($id===$_SESSION['admin_id']): ?>
   <input type="hidden" name="role" value="ADMIN"><input type="hidden" name="is_active" value="1">
   <small>Jūsų paskyra aktyvi. Savo administratoriaus teisių keisti negalite.</small>
  <?php else: ?>
   <label for="role">Paskyros teisės</label>
   <select id="role" name="role" aria-describedby="role-help">
    <?php foreach($roles as $code=>$label): ?><option value="<?php echo $code; ?>" <?php echo $row['role']===$code?'selected':''; ?>><?php echo $label; ?></option><?php endforeach; ?>
   </select>
   <small id="role-help">Darbuotojas tvarko prieinamumą, užsakymus ir jų pauzę. Administratorius taip pat keičia meniu, kainas, nustatymus ir paskyras.</small>
   <label for="is_active">Prieiga</label>
   <select id="is_active" name="is_active"><option value="1">Aktyvi</option><option value="0" <?php echo !$row['is_active']?'selected':''; ?>>Išjungta</option></select>
  <?php endif; ?>
  <?php if($id): ?><small>Išsaugojus pakeitimus, kiti šios paskyros prisijungimai baigsis.</small><?php endif; ?>
  <div class="account-actions"><button class="btn" type="submit"><?php echo $id?'Išsaugoti pakeitimus':'Sukurti paskyrą'; ?></button><a href="staff.php">Atšaukti</a></div>
 </form>
<?php else: ?>
 <ul class="account-list">
 <?php foreach(dbStatement('SELECT id,username,role,is_active FROM staff_users ORDER BY is_active DESC,username')->fetchAll() as $staff): ?>
  <li><div><strong><?php echo escape($staff['username']); ?></strong><?php echo (int)$staff['id']===$_SESSION['admin_id']?' (jūs)':''; ?>
   <small><?php echo $roles[$staff['role']]; ?></small></div>
   <span class="admin-badge <?php echo $staff['is_active']?'available':'sold'; ?>"><?php echo $staff['is_active']?'Aktyvi':'Išjungta'; ?></span>
   <a href="?id=<?php echo (int)$staff['id']; ?>" aria-label="Redaguoti <?php echo escape($staff['username']); ?>">Redaguoti</a>
  </li>
 <?php endforeach; ?>
 </ul>
<?php endif; ?>
</main>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
