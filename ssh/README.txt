============================================================
  PANDUAN SSH KE KOMPUTER INI (DESKTOP-CTFTEIV)
  Disiapkan: 22 Okt 2026
============================================================

INFO KOMPUTER
--------------
Hostname          : DESKTOP-CTFTEIV
User Windows      : LAB TERPADU   (hati-hati, ada spasi)
IP di WiFi/router : 10.97.104.111
IP Tailscale     : 100.113.186.125   <-- PAKAI INI UNTUK AKSES DARI LUAR
Port SSH          : 22


------------------------------------------------------------
CARA 1: DARI LUAR (internet / di mana saja)  <-- REKOMENDASI
------------------------------------------------------------
Wajib: device Anda harus sudah install & login Tailscale
dengan akun yang sama (labterpadu.uns2026@gmail.com).
Download: https://tailscale.com/download   (HP/laptop semua OS)

Lalu jalankan SSH:

  Windows (cmd/PowerShell):
      ssh "LAB TERPADU"@100.113.186.125

  HP Android (app: Termius / JuiceSSH / Termux):
      Host/Address : 100.113.186.125
      Port         : 22
      Username     : LAB TERPADU
      Auth         : Password  ATAU  Private key (file id_ed25519)

  iPhone/Mac (app: Termius, Blink, Prompt, atau terminal):
      Cara sama seperti di atas.

Login pakai PASSWORD Windows Anda, atau private key id_ed25519.


------------------------------------------------------------
CARA 2: DARI DALAM RUANGAN / WIFI YANG SAMA (LAN)
------------------------------------------------------------
  ssh "LAB TERPADU"@10.97.104.111


------------------------------------------------------------
PRIVATE KEY (opsional, lebih aman tanpa password)
------------------------------------------------------------
File:  Documents\SSH Setup\id_ed25519  (private key)
       Documents\SSH Setup\id_ed25519.pub  (public key)

- Simpan id_ed25519 di device Anda lalu import di app SSH.
- Jangan pernah membagikan file id_ed25519 ke siapa pun.
- Kalau mau bikin key BARU khusus device Anda sendiri,
  generate di device itu lalu tempel public key-nya ke:
      C:\ProgramData\ssh\administrators_authorized_keys
  (butuh admin) — atau minta saja ditambahkan.

============================================================
KEAMANAN
============================================================
- Port 22 TIDAK dibuka langsung ke internet (tidak ada
  port forwarding). Akses dari luar hanya lewat Tailscale
  (VPN pribadi terenkripsi) = aman dari pemindaian publik.
- Akun yang bisa SSH: hanya "LAB TERPADU" (admin).
- Password kosong DITOLAK (PermitEmptyPasswords no).
============================================================