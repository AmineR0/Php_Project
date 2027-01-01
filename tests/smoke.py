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
page, _, _ = request(admin, data={"action":"logout","token":t})
assert "Connexion" in page
print("HTTP smoke checks passed.")
