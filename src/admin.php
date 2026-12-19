<?php
if(!$admin)stop(403,'Akses ditolak.');
$issued=null;
if(str_starts_with($action,'admin_')){
    failLimit('admin-changes'.$user['id'],40);
    try{
        $db->beginTransaction();
        $id=(int)post('id');
        if($action==='admin_invite'){
            invite(post('name'),post('role'));
            $id=(int)$db->lastInsertId();
            audit('invite',null,$id);
            $notice='Undangan disiapkan. Verifikasi identitas sebelum memberikan kode.';
        }elseif($action==='admin_client'){
            $name=post('name');
            if(!$name||mb_strlen($name)>100)throw new DomainException('Periksa nama klien.');
            $clients=sql('SELECT * FROM sgm_clients ORDER BY id FOR UPDATE')->fetchAll();
            $client=array_column($clients,null,'id')[$id]??null;
            $on=post('active')==='on';
            if(!$client)throw new DomainException('Klien tidak ditemukan.');
            if($on&&!$client['active']&&!array_filter(sql('SELECT * FROM dc WHERE client_id=?',[$id])->fetchAll(),'officialPin')){
                throw new DomainException('Siapkan master terverifikasi sebelum mengaktifkan klien.');
            }
            if(!$on&&$client['active']&&array_sum(array_column($clients,'active'))<=1)throw new DomainException('Sisakan satu klien aktif.');
            sql('UPDATE sgm_clients SET name=?,active=? WHERE id=?',[$name,(int)$on,$id]);
            audit('client_update',null,null,$id);
            $notice='Pengaturan klien disimpan.';
        }else{
            $target=sql('SELECT * FROM sgm_users WHERE id=? FOR UPDATE',[$id])->fetch();
            if(!$target||$id===(int)$user['id'])throw new DomainException('Pilih akun lain.');
            if($action==='admin_code'){
                if(!post('confirmed')||(!$target['active']&&!$target['pending']))throw new DomainException('Periksa status dan konfirmasi identitas pemilik.');
                failLimit('issue'.$ip,15,900);
                $issued=issueCode($id,(bool)$target['pending']);
                audit($target['pending']?'activation_issued':'reset_issued',null,$id);
                $notice='Berikan kode satu kali melalui kanal privat kepada '.$target['username'].'. Kode berlaku 15 menit.';
            }elseif($action==='admin_update'){
                $next=post('role');
                $email=post('email')?:null;
                if(!isset(ROLES[$next])||($email&&(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL))))throw new DomainException('Periksa peran dan email.');
                if(!post('confirmed'))throw new DomainException('Konfirmasi identitas dan persetujuan peran terlebih dahulu.');
                $enabled=!$target['pending']&&post('active')==='on';
                sql('UPDATE sgm_users SET role=?,active=?,email=?,session_version=session_version+1 WHERE id=?',[$next,(int)$enabled,$email,$id]);
                sql('DELETE FROM sgm_tokens WHERE user_id=?',[$id]);
                audit('account_update',null,$id);
                $notice='Akun diperbarui. Sesi dan kode lama sudah dicabut.';
            }else throw new DomainException('Aksi tidak tersedia.');
        }
        $db->commit();
    }catch(DomainException|PDOException $ex){
        if($db->inTransaction())$db->rollBack();
        $issued=null;
        $error=$ex instanceof DomainException?$ex->getMessage():'Periksa duplikasi atau koneksi database.';
    }
}
$accounts=sql('SELECT id,username,role,email,active,pending FROM sgm_users ORDER BY username')->fetchAll();
$clients=sql('SELECT * FROM sgm_clients ORDER BY id')->fetchAll();
$events=sql('SELECT a.*,u.username FROM sgm_audit a LEFT JOIN sgm_users u ON u.id=a.actor ORDER BY a.id DESC LIMIT 60')->fetchAll();
