from pymongo import MongoClient
from pymongo import ASCENDING

client = MongoClient("mongodb://admin:admin@localhost:27018/kockyDB?authSource=admin")
db = client["kockyDB"]
kolekce = db["Karty"]

def vytvorit_index_na_nazvu():
    """
    Vytvoří vzestupný index na poli 'name'.
    Index se vytvoří pouze, pokud již neexistuje.
    """
    try:
        # Používáme ASCENDING (1) pro normální textový index
        kolekce.create_index([("name", ASCENDING)])
        print("✅ Index na poli 'name' úspěšně vytvořen (nebo již existoval).")
    except Exception as e:
        print(f"❌ Chyba při vytváření indexu: {e}")

vytvorit_index_na_nazvu()