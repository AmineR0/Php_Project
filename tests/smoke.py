"""Exercise the running CRM using only the Python standard library."""
import csv
import io
import re
import urllib.parse
import urllib.request
import http.cookiejar
import urllib.error
import os

BASE = os.getenv("SILLAGE_TEST_URL", "http://127.0.0.1:8767/")

def browser():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

def request(client, path="", data=None):
    body = urllib.parse.urlencode(data).encode() if data is not None else None
    with client.open(BASE + path, data=body, timeout=10) as response:
        return response.read().decode("utf-8-sig"), response.geturl(), response.headers

def token(page):
    return re.search(r'name="token" value="([^"]+)"', page).group(1)

def login(client, email):
    page, _, headers = request(client)
    assert headers["X-Content-Type-Options"] == "nosniff"
    assert "Connexion" in page
    page, _, _ = request(client, data={"action":"login","token":token(page),
        "email":email,"password":"Sillage-demo1"})
    assert "Tableau de bord" in page
    return token(page)

admin = browser()
t = login(admin, "admin@example.test")
for route, label in (("leads","Leads"),("board","Pipeline"),("agenda","Agenda"),
                     ("analytics","Analyse commerciale"),("users","Vue des utilisateurs"),
                     ("notifications","Actions à surveiller"),("search","Recherche globale"),
                     ("settings","Champs personnalisés"),("import","Importer des leads")):
    page, _, _ = request(admin, "?p="+route)
    assert label in page, route
page, _, _ = request(admin, "?p=leads&new=1", {"action":"save","token":"bad",
    "name":"Must not exist","email":"bad@example.test","stage":"0","owner":"1"})
assert "Session expirée" in page
page, url, _ = request(admin, "?p=leads&new=1", {"action":"save","token":t,
    "name":"=Smoke Test","email":"smoke@example.test","company":"Demo smoke",
    "stage":"0","owner":"1","notes":"Smoke test"})
lead = urllib.parse.parse_qs(urllib.parse.urlsplit(url).query)["id"][0]
assert "Lead enregistré" in page
page, _, _ = request(admin, "?id="+lead, {"action":"stage","token":t,"stage":"2"})
assert "Statut mis à jour" in page
# BF08–10: independently create, edit, close and filter each activity type.
for kind, detail, context in (("0","BF08 rappel unique","Téléphone"),
                              ("1","BF09 rendez-vous unique","Bureau"),
                              ("2","BF10 interaction unique","E-mail")):
    page, _, _ = request(admin, "?id="+lead, {
        "action":"activity","token":t,"aid":"0","kind":kind,
        "scheduled":"2030-03-14T10:30","detail":detail,"context":context})
    assert "Suivi mis à jour" in page and detail in page, kind
page, _, _ = request(admin, "?id="+lead+"&kind=0")
assert "BF08 rappel unique" in page and "BF09 rendez-vous unique" not in page
aid = re.search(r'name="aid" value="([1-9][0-9]*)"', page).group(1)
page, _, _ = request(admin, "?id="+lead, {
    "action":"activity","token":t,"aid":aid,"kind":"0",
    "scheduled":"2030-03-15T11:30","detail":"BF08 rappel modifié","context":"Téléphone"})
assert "BF08 rappel modifié" in page
page, _, _ = request(admin, "?p=agenda&kind=0")
assert "BF08 rappel modifié" in page and "BF09 rendez-vous unique" not in page
page, _, _ = request(admin, "?p=agenda&kind=1")
assert "BF09 rendez-vous unique" in page and "BF08 rappel modifié" not in page
page, _, _ = request(admin, "?id="+lead, {"action":"done","token":t,"aid":aid})
assert "Suivi mis à jour" in page
page, _, _ = request(admin, "?id="+lead+"&kind=0&history=done")
assert "BF08 rappel modifié" in page and "BF10 interaction unique" not in page
page, _, _ = request(admin, "?id="+lead+"&kind=2&history=done")
assert "BF10 interaction unique" in page and "BF08 rappel modifié" not in page
page, _, _ = request(admin, "?id="+lead, {
    "action":"activity","token":t,"aid":"0","kind":"2",
    "scheduled":"2030-03-14T10:30","detail":"BF10 canal absent","context":""})
assert "Suivi mis à jour" not in page
# BF11: every requested counter is directly accessible on the dashboard.
page, _, _ = request(admin, "?p=home")
metrics = re.search(r'<div class="metrics dashboard-metrics">(.*?)</div>\s*<div class="dashboard-insights">',page,re.S).group(1)
for label in ("Total leads","Nouveaux","En négociation","Convertis","Perdus"):
    assert re.search(re.escape(label)+r"<strong>[0-9]+</strong>",metrics), label
assert 'href="?p=leads&stage=4"' in metrics
export, _, headers = request(admin, "?p=leads&q=smoke%40example.test&export=csv")
assert "text/csv" in headers["Content-Type"]
assert any(row[0]=="'=Smoke Test" for row in csv.reader(io.StringIO(export),delimiter=";"))
commercial = browser()
ct = login(commercial,"salma@example.test")
try:
    request(commercial,"?id="+lead)
    raise AssertionError("commercial accessed another owner's lead")
except urllib.error.HTTPError as error:
    assert error.code == 404
page, _, _ = request(commercial,"?p=users")
assert "Vue des utilisateurs" not in page
page, _, _ = request(admin, "?id="+lead, {"action":"set_archive","token":t,"archived":"1"})
assert "Lead archivé" in page
page, _, _ = request(admin, "?id="+lead, {"action":"set_archive","token":t,"archived":"0"})
assert "Lead restauré" in page
# BF03: create, consult, modify and disable a commercial account.
page, _, _ = request(admin, "?p=users", {"action":"user","token":t,"uid":"0",
    "name":"BF03 Commercial","email":"bf03@example.test","password":"Sillage-demo1","active":"on"})
assert "Compte enregistré" in page
account = next(part for part in page.split('<details class="box user-list">') if "bf03@example.test" in part)
uid = re.search(r'name="uid" value="([1-9][0-9]*)"',account).group(1)
bf03 = browser()
login(bf03,"bf03@example.test")
page, _, _ = request(admin, "?p=users", {"action":"user","token":t,"uid":uid,
    "name":"BF03 Désactivé","email":"bf03@example.test","password":""})
assert "Compte enregistré" in page and "BF03 Désactivé" in page
page, _, _ = request(bf03,"?p=leads")
assert "Connexion" in page
page, _, _ = request(bf03,data={"action":"login","token":token(page),
    "email":"bf03@example.test","password":"Sillage-demo1"})
assert "Identifiants incorrects" in page
page, _, _ = request(admin, data={"action":"logout","token":t})
assert "Connexion" in page
print("HTTP smoke checks passed.")
