"""Uji alur end-to-end lewat HTTP (php -S + SQLite sementara).  Jalankan dari folder proyek:  python3 tests/test_flow.py"""
import os, re, sqlite3, subprocess, sys, tempfile, time, urllib.parse, urllib.request, http.cookiejar
from datetime import datetime, timedelta

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DB = os.path.join(tempfile.mkdtemp(), "t.sqlite"); PORT = 8765; BASE = f"http://127.0.0.1:{PORT}"
env = dict(os.environ, VH_DB_DRIVER="sqlite", VH_SQLITE=DB)
srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{PORT}", "-t", ROOT], env=env, stdout=subprocess.DEVNULL, stderr=subprocess.PIPE)
time.sleep(1.0)

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None

class Client:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
    def get(self, path):
        try:
            r = self.op.open(BASE + path); return r.status, r.read().decode(), r.headers
        except urllib.error.HTTPError as e: return e.code, e.read().decode(), e.headers
    def post(self, path, token=True, **data):
        if token:
            data["_csrf"] = self.csrf()
        try:
            r = self.op.open(BASE + path, urllib.parse.urlencode(data).encode()); return r.status, r.read().decode(), r.headers
        except urllib.error.HTTPError as e: return e.code, e.read().decode(), e.headers
    def csrf(self):
        for p in ("/login.php", "/register.php", "/kegiatan.php"):
            m = re.search(r'name="_csrf" value="(\w+)"', self.get(p)[1])
            if m: return m.group(1)
        raise RuntimeError("csrf token tidak ditemukan")

def ok(cond, msg):
    print(("PASS " if cond else "FAIL ") + msg)
    if not cond: raise AssertionError(msg)
def has(r, s): return s in r[1]
def login(email, pw):
    c = Client(); r = c.post("/login.php", email=email, password=pw); return c, r
f = lambda d: d.strftime("%Y-%m-%d %H:%M:%S"); fi = lambda d: d.strftime("%Y-%m-%dT%H:%M")
n = datetime.now()
def dbx(sql, *a):
    d = sqlite3.connect(DB); r = d.execute(sql, a).fetchall(); d.commit(); d.close(); return r

try:
    anon = Client()
    r = anon.post("/setup.php", token=False, admin_email="admin@volunteerhub.id", admin_password="admin123")
    ok(has(r, "Akun admin dibuat") and has(r, "Tabel berhasil dibuat"), "setup.php: tabel + admin dibuat")
    ok(not dbx("select name from sqlite_master where name like '%notif%'"), "tidak ada tabel notifikasi (sesuai SRS)")

    v, o = Client(), Client()
    r = v.post("/register.php", role="volunteer", nama="Vol Satu", email="v1@t.id", password="secret1", domisili="Bandung")
    ok(has(r, "Akun berhasil dibuat"), "registrasi volunteer")
    r = v.post("/register.php", role="volunteer", nama="X", email="v1@t.id", password="secret1"); ok(has(r, "Email sudah terdaftar"), "email duplikat ditolak")
    r = v.post("/register.php", role="volunteer", nama="X", email="x@t.id", password="123"); ok(has(r, "minimal 6"), "password pendek ditolak")
    o.post("/register.php", role="organisasi", nama="Org", email="o1@t.id", password="secret1", nama_organisasi="Org Satu", alamat="x")
    v, r = login("v1@t.id", "secret1"); ok(has(r, "Cari Kegiatan"), "login volunteer")
    _, r = login("v1@t.id", "salah"); ok(has(r, "Email atau password salah"), "login salah ditolak")
    o, r = login("o1@t.id", "secret1"); ok(has(r, "Menunggu"), "login organisasi (status Menunggu)")
    ok(dbx("select password_hash from user where email='v1@t.id'")[0][0].startswith("$2y$"), "password tersimpan ter-hash (bcrypt)")

    r = o.get("/org/kegiatan_form.php"); ok("belum terverifikasi" in r[1], "org belum terverifikasi dilarang buat kegiatan")
    a, r = login("admin@volunteerhub.id", "admin123"); ok(has(r, "Panel Admin"), "login admin")
    oid = dbx("select user_id from user where email='o1@t.id'")[0][0]
    r = a.post("/admin/index.php", tipe="org", id=oid, aksi="tolak", alasan=""); ok(has(r, "Sertakan alasan"), "tolak organisasi wajib alasan")
    a.post("/admin/index.php", tipe="org", id=oid, aksi="tolak", alasan="Dokumen kurang")
    ok("Dokumen kurang" in o.get("/org/index.php")[1], "organisasi melihat status ditolak + alasan")
    r = a.post("/admin/index.php", tipe="org", id=oid, aksi="verifikasi"); ok(has(r, "diperbarui"), "admin verifikasi organisasi")

    body = dict(nama_kegiatan="Tes Kegiatan", kategori="Pendidikan", lokasi="Bandung", tanggal=fi(n + timedelta(hours=2)), durasi_jam="3", kuota="1",
                deadline_pendaftaran=fi(n + timedelta(hours=1)), persyaratan="mengajar", deskripsi="d")
    r = o.post("/org/kegiatan_form.php", **{**body, "kuota": "0"}); ok(has(r, "Kuota tidak valid"), "kuota 0 ditolak")
    r = o.post("/org/kegiatan_form.php", **{**body, "deadline_pendaftaran": fi(n + timedelta(hours=5))}); ok(has(r, "Deadline"), "deadline setelah mulai ditolak")
    r = o.post("/org/kegiatan_form.php", **body); ok(has(r, "Kegiatan tersimpan"), "kegiatan tersimpan + QR dibuat")
    kid = dbx("select kegiatan_id from kegiatan")[0][0]; kode = dbx("select kode_qr from kegiatan")[0][0]
    r = o.get(f"/qr.php?id={kid}"); ok(r[0] == 200 and "image/svg+xml" in r[2]["Content-Type"] and "<path" in r[1], "QR svg tersedia untuk organisasi")
    ok(v.get(f"/kegiatan_detail.php?id={kid}")[0] == 404, "kegiatan belum dimoderasi tak tampil")
    ok(v.get(f"/qr.php?id={kid}")[0] == 403, "volunteer tak boleh ambil QR")
    r = a.post("/admin/index.php", tipe="keg", id=kid, aksi="tolak", alasan=""); ok(has(r, "Sertakan alasan"), "moderasi tolak wajib alasan")
    a.post("/admin/index.php", tipe="keg", id=kid, aksi="setujui")
    ok("Tes Kegiatan" in v.get("/kegiatan.php?skill=mengajar&kategori=Pendidikan")[1], "cari & filter skill/kategori")
    ok("Kegiatan tidak ditemukan" in v.get("/kegiatan.php?skill=menyelam")[1], "filter tanpa hasil")
    ok("Tes Kegiatan" in v.get("/kegiatan.php?durasi=3&lokasi=band")[1] and "tidak ditemukan" in v.get("/kegiatan.php?durasi=2")[1], "filter durasi & lokasi")

    r = v.post("/daftar.php", id=kid); ok(has(r, "Menunggu Verifikasi"), "daftar kegiatan")
    r = v.post("/daftar.php", id=kid); ok(has(r, "sudah pernah mendaftar"), "duplikasi ditolak")
    r = Client().post("/daftar.php", token=False, id=kid); ok(r[0] == 400, "POST tanpa CSRF ditolak")
    r = Client().post("/daftar.php", id=kid); ok(has(r, "Masuk") and "login" in r[1].lower(), "belum login -> halaman login")

    r = v.post("/checkin.php", kode="ngawur"); ok(has(r, "QR Code tidak valid"), "QR tidak valid")
    r = v.post("/checkin.php", kode=kode); ok(has(r, "belum berstatus Diterima") or has(r, "belum berlangsung"), "check-in sebelum waktunya ditolak")
    pid = dbx("select pendaftaran_id from pendaftaran")[0][0]
    r = o.post("/org/pendaftar.php", pid=pid, aksi="terima"); ok(has(r, "Pendaftar diterima"), "org terima pendaftar")
    ok("Diterima" in v.get("/akun.php")[1], "volunteer melihat status Diterima di akun")
    v2 = Client(); v2.post("/register.php", role="volunteer", nama="Vol Dua", email="v2@t.id", password="secret1"); v2, _ = login("v2@t.id", "secret1")
    r = v2.post("/daftar.php", id=kid); ok(has(r, "kuota kegiatan ini telah penuh"), "kuota penuh")
    r = v.post("/checkin.php", kode=kode); ok(has(r, "belum berlangsung"), "check-in sebelum mulai ditolak")
    dbx("update kegiatan set tanggal=? where kegiatan_id=?", f(n - timedelta(hours=1)), kid)

    r = v.post("/checkin.php", kode=f"http://x/volunteerhub/checkin.php?kode={kode}"); ok(has(r, "Check-in berhasil"), "check-in via URL QR")
    r = v.post("/checkin.php", kode=kode); ok(has(r, "sudah melakukan check-in"), "check-in ganda ditolak")
    r = v2.post("/checkin.php", kode=kode); ok(has(r, "tidak terdaftar"), "non-peserta ditolak")

    r = o.post("/org/sertifikat.php", id=kid, aksi="kirim"); ok(has(r, "setelah kegiatan berstatus Selesai"), "sertifikat sebelum selesai ditolak")
    r = o.post("/org/sertifikat.php", id=kid, aksi="selesai"); ok(has(r, "ditandai selesai"), "tandai selesai")
    r = v.post("/checkin.php", kode=kode); ok(has(r, "kedaluwarsa"), "QR kedaluwarsa setelah selesai")
    r = o.post("/org/sertifikat.php", id=kid, aksi="kirim"); ok(has(r, "1 sertifikat dikirim"), "kirim sertifikat")
    r = o.post("/org/sertifikat.php", id=kid, aksi="kirim"); ok(has(r, "Tidak ada volunteer"), "tidak kirim ganda")
    t = v.get("/akun.php")[1]
    ok(re.search(r"<b>1</b><span>Kegiatan diikuti", t) and re.search(r"<b>3</b><span>Total jam", t) and re.search(r"<b>1</b><span>Sertifikat", t), "riwayat kontribusi otomatis (1 kegiatan, 3 jam, 1 sertifikat)")
    sid = int(re.search(r"sertifikat\.php\?id=(\d+)", t).group(1))
    ok("Sertifikat Partisipasi" in v.get(f"/sertifikat.php?id={sid}")[1], "lihat sertifikat")
    ok(v2.get(f"/sertifikat.php?id={sid}")[0] == 403, "sertifikat milik orang lain dilarang")
    ok(v.get("/admin/index.php")[0] == 403, "volunteer tak bisa akses admin")
    ok(o.get(f"/org/kegiatan_view.php?id={kid}")[0] == 200 and a.get(f"/org/index.php")[0] == 403, "kontrol akses per peran")
    r = v.post("/akun.php", nama="Vol Satu", domisili="Jakarta", skill="mengajar", minat="x", bio="halo"); ok(has(r, "Profil berhasil disimpan"), "ubah profil")
    r = o.post("/org/kegiatan_form.php?id=" + str(kid), **body); ok(has(r, "tidak dapat diubah"), "kegiatan selesai tak bisa diubah")

    # moderasi nonaktif + alasan terlihat org
    kid2 = o.post("/org/kegiatan_form.php", **{**body, "nama_kegiatan": "Kedua", "kuota": "5"}); k2 = dbx("select max(kegiatan_id) from kegiatan")[0][0]
    a.post("/admin/index.php", tipe="keg", id=k2, aksi="tolak", alasan="Tidak sesuai ketentuan")
    ok("Tidak sesuai ketentuan" in o.get("/org/index.php")[1], "organisasi melihat kegiatan ditolak + alasan")
    r = o.post(f"/org/kegiatan_form.php?id={k2}", **{**body, "nama_kegiatan": "Kedua revisi"})
    ok(dbx("select status from kegiatan where kegiatan_id=?", k2)[0][0] == "Menunggu Moderasi", "edit kegiatan ditolak -> kembali ke moderasi")

    for u in ("/", "/kegiatan.php", "/login.php", "/register.php", "/register.php?role=organisasi"):
        ok(Client().get(u)[0] == 200, f"GET {u}")
    print("\nSEMUA UJI LULUS")
finally:
    srv.terminate()
    err = srv.stderr.read().decode()
    bad = [l for l in err.splitlines() if re.search(r"Warning|Notice|Fatal|Deprecated|Parse error", l)]
    if bad: print("PHP LOG:", *bad[:10], sep="\n  ")
