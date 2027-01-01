"""Exercise the local assistant and confirmation API without an external API key."""
import json
import os
import re
import urllib.parse
import urllib.request
import urllib.error
import http.cookiejar

BASE = os.getenv("SILLAGE_TEST_URL", "http://127.0.0.1:8767/")
def browser():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def page(c,path="",data=None):
    body=urllib.parse.urlencode(data).encode() if data is not None else None
    with c.open(BASE+path,data=body,timeout=10) as r:
        return r.read().decode("utf-8-sig")
def token(p):
    return re.search(r'name="token" value="([^"]+)"',p).group(1)
def login(c,email):
    return token(page(c,data={"action":"login","token":token(page(c)),
        "email":email,"password":"Sillage-demo1"}))
def api(c,t,action="chat",status=200,**data):
    try:
        result=json.loads(page(c,data={"action":action,"token":t,**data}))
        assert status==200, result
        return result
    except urllib.error.HTTPError as error:
        result=json.loads(error.read())
        assert error.code==status, (error.code,result)
        return result
admin=browser()
t=login(admin,"admin@example.test")
state=api(admin,t,message="create lead Assistant Test, assistant-test@example.test")
assert state["pending"] and state["pending"]["previews"][0]["title"].startswith("Créer")
pid=state["pending"]["id"]
assert "Assistant Test" not in page(admin,"?p=leads&q=assistant-test%40example.test")
assert api(admin,t,"chat_state")["pending"]["id"]==pid
api(admin,t,"chat_apply",status=400,proposal_id="0"*32)
applied=api(admin,t,"chat_apply",proposal_id=pid)
assert applied["applied"] and applied["pending"] is None
receipt=applied["messages"][-1]
lead=int(urllib.parse.parse_qs(urllib.parse.urlsplit(receipt["links"][0]["url"]).query)["id"][0])
assert "Assistant Test" in page(admin,"?id="+str(lead))
api(admin,t,"chat_apply",status=400,proposal_id=pid)
def confirm(message):
    state=api(admin,t,message=message)
    assert state["pending"],state
    return api(admin,t,"chat_apply",proposal_id=state["pending"]["id"])
confirm(f"edit #{lead} company: Test SARL")
assert "Test SARL" in page(admin,"?id="+str(lead))
confirm(f"move #{lead} to converted")
confirm(f"edit #{lead} priority: 2")
confirm(f"schedule #{lead} 2030-01-02 10:00 Assistant reminder")
confirm(f"archive #{lead}")
assert "Fiche archivée" in page(admin,"?id="+str(lead))
confirm(f"restore #{lead}")
assert "Fiche du lead" in page(admin,"?id="+str(lead))
commercial=browser()
ct=login(commercial,"salma@example.test")
denied=api(commercial,ct,status=400,message=f"edit #{lead} company: Forbidden")
assert denied.get("error") and not denied.get("pending")
bad=api(commercial,"bad","chat_state",status=403)
assert "Session expirée" in bad["error"]
stats=api(admin,t,message="stats")
assert "Leads actifs" in stats["messages"][-1]["text"]
cleared=api(admin,t,"chat_clear")
assert cleared["messages"]==[] and cleared["pending"] is None
print("Assistant HTTP checks passed.")
assert "invalide" in api(admin,t,"chat_connect",400,router_key="bad")["error"]
assert "administrateur" in api(commercial,ct,"chat_connect",400,router_key="bad")["error"]
assert "Bonjour" in api(admin,t,message="Salut")["messages"][-1]["text"]
assert "Résultats" in api(admin,t,message="Cherche Omar")["messages"][-1]["text"]
confirm(f"Modifie l’entreprise de #{lead} en Casa Studio")
confirm(f"Planifie une relance pour #{lead} demain à 10h")
assert "Casa Studio" in page(admin,"?id="+str(lead))
