import re
from pymongo import MongoClient

# --- KONFIGURACE DATABÁZE (Stejná jako v docker-compose) ---
MONGO_URI = "mongodb://admin:admin@mongodb:27017/kockyDB?authSource=admin"
DB_NAME = "kockyDB"
COLLECTION_NAME = "karty" 

# --- FUNKCE PRO NORMALIZACI ---
def normalize_scryfall_url(url: str) -> str:
    """
    Čistí URL adresu Scryfall karty tím, že odstraňuje sekci jazykového kódu 
    a neanglického názvu za kódem sady a číslem (např. /ori/23/ja/...).
    """
    if not url or "scryfall.com/card/" not in url:
        return url # Pokud to není platná Scryfall URL karty, nic nedělat

    # Regulární výraz, který najde: /kód_jazyka/ a veškerý text, který následuje.
    # Příklad shody: /ja/akurosu-no-eiyu-kiton...
    # Hledáme / [2-3 malé znaky] / [jakýkoliv text na konci řetězce]
    pattern = r'/[a-z]{2,3}/.+$' 
    
    # Nahradí nalezenou sekci prázdným řetězcem
    normalized_url = re.sub(pattern, '', url)
    
    return normalized_url


def update_image_links():
    """Připojí se k MongoDB a aktualizuje odkazy v kolekci."""
    
    try:
        client = MongoClient(MONGO_URI, serverSelectionTimeoutMS=5000)
        db = client[DB_NAME]
        kolekce = db[COLLECTION_NAME]
        
        print(f"✅ Připojeno k MongoDB: {DB_NAME}.{COLLECTION_NAME}")

    except Exception as e:
        print(f"❌ CHYBA: Nepodařilo se připojit k databázi (je spuštěný Docker?): {e}")
        return

    # 1. Najít všechny dokumenty, kde URL obsahuje potenciální jazykový kód (/ja/, /de/ atd.)
    query = {"image_url": {"$regex": r'/[a-z]{2,3}/', "$options": "i"}}
    
    count_to_update = kolekce.count_documents(query)
    print(f"🔍 Nalezeno {count_to_update} karet s neanglickými URL k aktualizaci.")
    
    if count_to_update == 0:
        print("🎉 Žádné odkazy k normalizaci.")
        return

    # 2. Iterace a aktualizace
    updated_count = 0
    
    # Použijeme kurzor pro efektivní procházení dokumentů
    for karta in kolekce.find(query, projection=['image_url']):
        original_url = karta.get('image_url')
        
        if original_url:
            new_url = normalize_scryfall_url(original_url)
            
            if new_url != original_url:
                # Provedeme UPDATE v databázi, změníme pouze pole 'image_url'
                kolekce.update_one(
                    {'_id': karta['_id']},
                    {'$set': {'image_url': new_url}}
                )
                updated_count += 1
                
    print(f"✅ Normalizace dokončena. Celkem opraveno {updated_count} odkazů.")


if __name__ == "__main__":
    update_image_links()