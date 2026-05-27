import ijson
from pymongo import MongoClient
from pymongo import ASCENDING
import os

# --- 1. KONFIGURACE A PŘIPOJENÍ ---

# Pokud to pouštíš z Windows (PowerShellu), in_docker bude False
in_docker = os.environ.get("DOCKER", "").lower() == "true"

if in_docker:
    # Uvnitř Docker sítě používáme jméno služby 'mongo' a interní port 27017
    mongo_uri = "mongodb://admin:admin@mongo:27017/kockyDB?authSource=admin"
else:
    # Z Windows se musíme trefit do toho "vnějšího" portu, který jsme nastavili v docker-compose
    # Změnili jsme 27017:27017 na 27018:27017, takže zde musí být 27018!
    mongo_uri = "mongodb://admin:admin@localhost:27018/kockyDB?authSource=admin"

DB_NAME = "kockyDB"
COLLECTION_NAME = "Karty"

try:
    client = MongoClient(mongo_uri)
    db = client[DB_NAME]
    kolekce = db[COLLECTION_NAME]
    client.admin.command('ping')
    print(f"✅ Úspěšné připojení k MongoDB v Dockeru (přes port {'27017' if in_docker else '27018'})")

except Exception as e:
    print(f"❌ CHYBA: Nelze se připojit k MongoDB. Běží 'docker-compose up'? Chyba: {e}")
    exit()

# --- 2. VYTVOŘENÍ INDEXU ---
def vytvorit_index_na_nazvu():
    try:
        kolekce.create_index([("name", ASCENDING)])
        print("✅ Index na poli 'name' připraven.")
    except Exception as e:
        print(f"❌ Chyba indexu: {e}")

# --- 3. FUNKCE PRO IMPORT ---
def importovat_data():
    # TIP: Pokud je soubor ve stejné složce jako skript, stačí jen název souboru
    file_path = "all-cards-20251117225340.json"
    
    if not os.path.exists(file_path):
        print(f"❌ CHYBA: Soubor '{file_path}' nebyl nalezen v této složce!")
        return

    print("⏳ Importuji data (může to chvíli trvat)...")
    imported_count = 0
    
    with open(file_path, "r", encoding="utf-8") as f:
        for card in ijson.items(f, "item"):
            # Logika pro card_faces (oboustranné karty)
            if card.get("card_faces"):
                oracle_text = card["card_faces"][0].get("oracle_text")
                power = card["card_faces"][0].get("power")
                toughness = card["card_faces"][0].get("toughness")
            else:
                oracle_text = card.get("oracle_text")
                power = card.get("power")
                toughness = card.get("toughness")

            doc = {
                "_id": card.get("id"),
                "name": card.get("name"),
                "type_line": card.get("type_line"),
                "mana_cost": card.get("mana_cost"),
                "lang": card.get("lang"),
                "oracle_text": oracle_text,
                "power": power,
                "toughness": toughness,
                "image_url": card.get("image_uris", {}).get("normal"),
                "set_name": card.get("set_name"),
                "rarity": card.get("rarity"),
            }
            
            # replace_one s upsert=True je super – pokud karta existuje, aktualizuje ji, jinak vloží
            kolekce.replace_one({"_id": doc["_id"]}, doc, upsert=True)
            imported_count += 1
            if imported_count % 1000 == 0:
                print(f"   Zpracováno {imported_count} karet...")
            
    print(f"🎉 Import dokončen! Celkem {imported_count} karet je v databázi.")

if __name__ == "__main__":
    vytvorit_index_na_nazvu()
    importovat_data()