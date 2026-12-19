<?php if($user || $tab==='activate'):?>
<h1><?=$user?'Ubah kata sandi':'Aktivasi atau pemulihan'?></h1>
<form method="post"><?php token($user?'change':'redeem')?>
<?php if($user):?>
<label>Kata sandi saat ini<input type="password" name="current" autocomplete="current-password" required></label>
<?php else:?>
<p>Masukkan kode sekali pakai dari IT atau email terdaftar. Kode berlaku 15 menit.</p>
<label>Kode sekali pakai<input name="code" type="password" autocomplete="one-time-code" required maxlength="64"></label>
<?php endif;?>
<label>Kata sandi baru<input type="password" name="new_password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<small>Gunakan 12–72 karakter biasa. Setelah menyimpan, masuk kembali di semua perangkat.</small>
<button>Simpan kata sandi</button></form>
<?php elseif($tab==='forgot'):?>
<h1>Lupa kata sandi</h1>
<p>Jika email belum terhubung, hubungi administrator IT melalui kanal internal untuk memeriksa identitas.</p>
<form method="post"><?php token('forgot')?>
<label>Nama pengguna<input name="username" autocomplete="username" maxlength="80" required></label>
<button>Minta pemulihan</button></form>
<p><a href="?tab=activate">Masukkan kode</a></p>
<?php else:?>
<h1>Masuk ke ruang <?=getenv('SGM_DEMO')==='1'?'simulasi IT':'HR'?></h1>
<form method="post"><?php token('login')?>
<label>Nama pengguna<input name="username" autocomplete="username" required maxlength="80"></label>
<label>Kata sandi<input name="password" type="password" autocomplete="current-password" required></label>
<button>Masuk →</button></form>
<p><a href="?tab=forgot">Lupa kata sandi?</a></p>
<a href="?tab=activate">Aktivasi akun atau masukkan kode</a>
<?php endif;if(!$user&&in_array($tab,['forgot','activate'],true)):?><a href="/">Kembali ke halaman masuk</a><?php endif;?>
