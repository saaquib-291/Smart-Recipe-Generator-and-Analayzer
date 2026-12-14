"""
Fetch and normalize ~200+ multi-cuisine recipes from TheMealDB into database/catalog_200.json.
Produces deterministic, clean ingredient mappings, diet types, dietary tags,
prep/cook times, difficulty, and timed steps with zero external runtime calls.
"""

import json
import re
import time
import urllib.parse
import urllib.request
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent.parent
OUT_PATH = BASE_DIR / "database" / "catalog_200.json"

TARGET_AREAS = [
    "Indian", "Italian", "Mexican", "Chinese", "Japanese", "Thai", "French",
    "Greek", "Spanish", "Moroccan", "Turkish", "American", "British", "Vietnamese",
    "Egyptian", "Jamaican", "Malaysian", "Filipino", "Polish", "Portuguese",
    "Russian", "Canadian", "Irish", "Croatian", "Dutch", "Tunisian", "Kenyan",
    "Ukrainian",
]

# Canonical ingredient keyword mapping -> (canonical_name, category, diet_flag, allergen, is_staple, kcal, pro, carbs, fat, substitutes, aliases)
CANONICAL_RULES = [
    ("Salt", "Pantry Staple", "vegan", None, True, 0, 0, 0, 0, ["Sea Salt", "Kosher Salt"], ["salt", "sea salt", "kosher salt", "table salt", "namak"]),
    ("Water", "Pantry Staple", "vegan", None, True, 0, 0, 0, 0, [], ["water", "warm water", "cold water", "boiling water", "hot water"]),
    ("Olive Oil", "Oil & Fat", "vegan", None, True, 884, 0, 0, 100, ["Vegetable Oil", "Butter"], ["olive oil", "extra virgin olive oil", "oil", "vegetable oil", "cooking oil", "sunflower oil", "canola oil", "sesame oil", "mustard oil", "peanut oil", "coconut oil", "corn oil", "rapeseed oil"]),
    ("Black Pepper", "Pantry Staple", "vegan", None, True, 251, 10.4, 63.9, 3.3, ["White Pepper", "Cayenne"], ["black pepper", "pepper", "ground black pepper", "peppercorns", "white pepper", "cracked pepper"]),
    ("Chicken Breast", "Protein", "non-veg", None, False, 165, 31, 0, 3.6, ["Paneer", "Tofu", "Chickpeas"], ["chicken breast", "chicken", "chicken thighs", "chicken thigh", "chicken legs", "chicken drumsticks", "chicken wings", "boneless chicken", "roast chicken", "minced chicken"]),
    ("Beef", "Protein", "non-veg", None, False, 250, 26, 0, 15, ["Mushrooms", "Lentils", "Tofu"], ["beef", "minced beef", "ground beef", "beef brisket", "steak", "beef fillet", "sirloin", "rump steak", "chuck steak", "corned beef"]),
    ("Pork", "Protein", "non-veg", None, False, 242, 27, 0, 14, ["Chicken Breast", "Tofu"], ["pork", "pork chops", "pork belly", "pork shoulder", "pork tenderloin", "minced pork", "bacon", "ham", "prosciutto", "chorizo", "sausage", "sausages", "gammon"]),
    ("Lamb", "Protein", "non-veg", None, False, 294, 25, 0, 21, ["Beef", "Chickpeas"], ["lamb", "lamb shoulder", "lamb leg", "lamb chops", "minced lamb", "ground lamb", "mutton", "goat"]),
    ("Turkey", "Protein", "non-veg", None, False, 189, 29, 0, 7, ["Chicken Breast", "Tofu"], ["turkey", "turkey breast", "turkey mince"]),
    ("Salmon", "Seafood", "non-veg", "fish", False, 208, 20, 0, 13, ["Tofu", "Tuna"], ["salmon", "salmon fillet", "smoked salmon"]),
    ("White Fish", "Seafood", "non-veg", "fish", False, 96, 20, 0, 1.3, ["Tofu", "Chickpeas"], ["cod", "haddock", "white fish", "fish fillet", "tilapia", "sea bass", "halibut", "monkfish", "snapper", "trout", "mackerel", "sardines", "anchovies", "anchovy"]),
    ("Tuna", "Seafood", "non-veg", "fish", False, 132, 28, 0, 1.3, ["Chickpeas", "Salmon"], ["tuna", "canned tuna", "tuna steak"]),
    ("Prawns", "Seafood", "non-veg", "shellfish", False, 99, 24, 0.2, 0.3, ["Tofu", "Mushrooms"], ["prawns", "king prawns", "tiger prawns", "shrimp", "shrimps", "crab", "lobster", "mussels", "clams", "squid", "calamari", "scallops"]),
    ("Egg", "Protein", "egg", "eggs", False, 155, 13, 1.1, 11, ["Flaxseed Egg", "Silken Tofu"], ["egg", "eggs", "egg yolk", "egg yolks", "egg white", "egg whites", "free-range egg", "free-range eggs", "boiled egg"]),
    ("Tofu", "Protein", "vegan", "soy", False, 76, 8, 1.9, 4.8, ["Paneer", "Chickpeas"], ["tofu", "firm tofu", "silken tofu", "bean curd"]),
    ("Paneer", "Dairy", "veg", "dairy", False, 265, 18.3, 1.2, 20.8, ["Tofu", "Halloumi"], ["paneer", "cottage cheese", "indian cottage cheese"]),
    ("Milk", "Dairy", "veg", "dairy", False, 42, 3.4, 5, 1, ["Oat Milk", "Soy Milk", "Almond Milk"], ["milk", "whole milk", "semi-skimmed milk", "skim milk", "buttermilk", "evaporated milk", "condensed milk"]),
    ("Cream", "Dairy", "veg", "dairy", False, 340, 2.1, 2.8, 36, ["Coconut Milk", "Yogurt"], ["heavy cream", "double cream", "single cream", "sour cream", "whipping cream", "creme fraiche", "cream"]),
    ("Butter", "Dairy", "veg", "dairy", False, 717, 0.9, 0.1, 81, ["Olive Oil", "Ghee"], ["butter", "unsalted butter", "salted butter", "melted butter", "chilled butter"]),
    ("Ghee", "Dairy", "veg", "dairy", False, 900, 0, 0, 100, ["Butter", "Olive Oil"], ["ghee", "clarified butter"]),
    ("Cheese", "Dairy", "veg", "dairy", False, 402, 25, 1.3, 33, ["Nutritional Yeast", "Vegan Cheese"], ["cheese", "cheddar", "cheddar cheese", "mozzarella", "parmesan", "parmigiano", "feta", "goat cheese", "cream cheese", "ricotta", "gruyere", "pecorino", "monterey jack", "halloumi", "mascarpone"]),
    ("Yogurt", "Dairy", "veg", "dairy", False, 59, 10, 3.6, 0.4, ["Coconut Yogurt", "Soy Yogurt"], ["yogurt", "yoghurt", "greek yogurt", "plain yogurt", "natural yoghurt", "curd", "dahi"]),
    ("Coconut Milk", "Dairy Alternative", "vegan", None, False, 230, 2.3, 5.5, 24, ["Cream", "Oat Milk"], ["coconut milk", "coconut cream"]),
    ("Tomato", "Vegetable", "vegan", None, False, 18, 0.9, 3.9, 0.2, ["Tomato Puree", "Bell Pepper"], ["tomato", "tomatoes", "cherry tomatoes", "plum tomatoes", "chopped tomatoes", "tinned tomatoes", "diced tomatoes", "passata", "tomato puree", "tomato paste", "sun-dried tomatoes"]),
    ("Onion", "Vegetable", "vegan", None, False, 40, 1.1, 9.3, 0.1, ["Shallot", "Leek"], ["onion", "onions", "red onion", "red onions", "yellow onion", "white onion", "brown onion", "shallot", "shallots", "spring onion", "spring onions", "scallion", "scallions", "green onion"]),
    ("Garlic", "Spice & Herb", "vegan", None, False, 149, 6.4, 33.1, 0.5, ["Garlic Powder", "Asafoetida"], ["garlic", "garlic clove", "garlic cloves", "minced garlic", "garlic powder", "roasted garlic"]),
    ("Ginger", "Spice & Herb", "vegan", None, False, 80, 1.8, 17.8, 0.8, ["Ginger Powder"], ["ginger", "fresh ginger", "root ginger", "ginger paste", "ground ginger"]),
    ("Potato", "Vegetable", "vegan", None, False, 77, 2, 17.5, 0.1, ["Sweet Potato", "Cauliflower"], ["potato", "potatoes", "baby potatoes", "new potatoes", "russet potato", "mashed potato"]),
    ("Sweet Potato", "Vegetable", "vegan", None, False, 86, 1.6, 20.1, 0.1, ["Potato", "Carrot"], ["sweet potato", "sweet potatoes", "yam"]),
    ("Carrot", "Vegetable", "vegan", None, False, 41, 0.9, 9.6, 0.2, ["Sweet Potato", "Bell Pepper"], ["carrot", "carrots", "baby carrots"]),
    ("Spinach", "Vegetable", "vegan", None, False, 23, 2.9, 3.6, 0.4, ["Kale", "Chard"], ["spinach", "baby spinach", "kale", "greens", "collard greens", "bok choy", "pak choi"]),
    ("Bell Pepper", "Vegetable", "vegan", None, False, 31, 1, 6, 0.3, ["Zucchini", "Carrot"], ["bell pepper", "bell peppers", "red pepper", "green pepper", "yellow pepper", "red bell pepper", "capsicum", "sweet pepper", "pepper"]),
    ("Chili Pepper", "Spice & Herb", "vegan", None, False, 40, 1.9, 8.8, 0.4, ["Cayenne", "Paprika"], ["chili", "chilli", "red chili", "green chili", "jalapeno", "jalapenos", "serrano", "habanero", "scotch bonnet", "birdseye chili", "chili flakes", "red pepper flakes", "cayenne"]),
    ("Mushroom", "Vegetable", "vegan", None, False, 22, 3.1, 3.3, 0.3, ["Eggplant", "Tofu"], ["mushroom", "mushrooms", "button mushrooms", "chestnut mushrooms", "shiitake", "portobello", "cremini"]),
    ("Eggplant", "Vegetable", "vegan", None, False, 25, 1, 5.9, 0.2, ["Zucchini", "Mushroom"], ["eggplant", "aubergine", "aubergines"]),
    ("Zucchini", "Vegetable", "vegan", None, False, 17, 1.2, 3.1, 0.3, ["Cucumber", "Bell Pepper"], ["zucchini", "courgette", "courgettes", "squash", "butternut squash", "pumpkin"]),
    ("Broccoli", "Vegetable", "vegan", None, False, 34, 2.8, 6.6, 0.4, ["Cauliflower", "Green Beans"], ["broccoli", "broccolini", "cauliflower"]),
    ("Peas", "Vegetable", "vegan", None, False, 81, 5.4, 14.5, 0.4, ["Edamame", "Green Beans"], ["peas", "green peas", "frozen peas", "sugar snap peas", "snow peas", "green beans", "french beans", "broad beans", "edamame"]),
    ("Corn", "Vegetable", "vegan", None, False, 86, 3.2, 19, 1.2, ["Peas", "Bell Pepper"], ["corn", "sweetcorn", "sweet corn", "corn kernels", "baby corn"]),
    ("Cabbage", "Vegetable", "vegan", None, False, 25, 1.3, 5.8, 0.1, ["Lettuce", "Kale"], ["cabbage", "red cabbage", "white cabbage", "savoy cabbage", "napa cabbage", "lettuce", "romaine"]),
    ("Celery", "Vegetable", "vegan", None, False, 16, 0.7, 3, 0.2, ["Fennel", "Leek"], ["celery", "celery stalk", "celery sticks", "fennel"]),
    ("Cucumber", "Vegetable", "vegan", None, False, 15, 0.7, 3.6, 0.1, ["Zucchini", "Celery"], ["cucumber", "avocado"]),
    ("Avocado", "Fruit", "vegan", None, False, 160, 2, 8.5, 14.7, ["Yogurt", "Olive Oil"], ["avocado", "avocados"]),
    ("Lemon", "Fruit", "vegan", None, False, 29, 1.1, 9.3, 0.3, ["Lime", "Vinegar"], ["lemon", "lemons", "lemon juice", "lemon zest"]),
    ("Lime", "Fruit", "vegan", None, False, 30, 0.7, 10.5, 0.2, ["Lemon", "Vinegar"], ["lime", "limes", "lime juice", "lime zest"]),
    ("Banana", "Fruit", "vegan", None, False, 89, 1.1, 22.8, 0.3, ["Mango", "Applesauce"], ["banana", "bananas"]),
    ("Apple", "Fruit", "vegan", None, False, 52, 0.3, 13.8, 0.2, ["Pear", "Mango"], ["apple", "apples", "braeburn apples", "bramley apples", "pear", "pears"]),
    ("Berries", "Fruit", "vegan", None, False, 57, 0.7, 14.5, 0.3, ["Banana", "Apple"], ["strawberries", "blueberries", "raspberries", "blackberries", "cranberries", "cherries", "berries"]),
    ("Citrus & Mango", "Fruit", "vegan", None, False, 47, 0.9, 11.8, 0.1, ["Lemon", "Pineapple"], ["orange", "oranges", "orange juice", "orange zest", "mango", "pineapple", "peach", "apricots", "raisins", "sultanas", "dates"]),
    ("Rice", "Grain", "vegan", None, False, 130, 2.7, 28.2, 0.3, ["Quinoa", "Couscous"], ["rice", "basmati rice", "jasmine rice", "white rice", "brown rice", "arborio rice", "sushi rice", "long grain rice", "wild rice"]),
    ("Pasta", "Grain", "vegan", "gluten", False, 131, 5, 25, 1.1, ["Gluten-Free Pasta", "Zucchini"], ["pasta", "spaghetti", "penne", "macaroni", "fettuccine", "linguine", "tagliatelle", "lasagne sheets", "orzo", "rigatoni", "fusilli", "vermicelli"]),
    ("Noodles", "Grain", "vegan", "gluten", False, 138, 4.5, 25.2, 2.1, ["Rice Noodles", "Pasta"], ["noodles", "rice noodles", "egg noodles", "udon", "ramen", "glass noodles", "soba"]),
    ("Bread", "Grain", "vegan", "gluten", False, 265, 9, 49, 3.2, ["Gluten-Free Bread", "Tortilla"], ["bread", "breadcrumbs", "bread crumbs", "panko", "baguette", "ciabatta", "brioche", "bun", "buns", "rolls", "pita", "flatbread", "naan", "tortilla", "tortillas", "taco shells", "pastry", "puff pastry", "shortcrust pastry", "filo pastry"]),
    ("Flour", "Grain", "vegan", "gluten", False, 364, 10.3, 76.3, 1, ["Oat Flour", "Almond Flour"], ["flour", "plain flour", "all-purpose flour", "all purpose flour", "self-raising flour", "bread flour", "cornstarch", "cornflour", "gram flour", "semolina", "starch"]),
    ("Oats", "Grain", "vegan", None, False, 389, 16.9, 66.3, 6.9, ["Quinoa Flakes", "Rice"], ["oats", "rolled oats", "oatmeal", "quinoa", "couscous", "bulgur", "barley", "polenta"]),
    ("Chickpeas", "Legume", "vegan", None, False, 164, 8.9, 27.4, 2.6, ["Kidney Beans", "Lentils"], ["chickpeas", "chickpea", "garbanzo beans", "chana"]),
    ("Lentils", "Legume", "vegan", None, False, 116, 9, 20.1, 0.4, ["Chickpeas", "Black Beans"], ["lentils", "red lentils", "green lentils", "brown lentils", "puy lentils", "dal"]),
    ("Beans", "Legume", "vegan", None, False, 127, 8.7, 22.8, 0.5, ["Chickpeas", "Lentils"], ["kidney beans", "black beans", "cannellini beans", "haricot beans", "butter beans", "pinto beans", "baked beans", "refried beans", "broad beans"]),
    ("Soy Sauce", "Condiment", "vegan", "soy", False, 53, 8.1, 4.9, 0.6, ["Tamari", "Coconut Aminos"], ["soy sauce", "light soy sauce", "dark soy sauce", "tamari", "teriyaki", "miso", "fish sauce", "oyster sauce", "worcestershire sauce", "hoisin sauce"]),
    ("Vinegar", "Condiment", "vegan", None, False, 18, 0, 0.9, 0, ["Lemon", "Lime"], ["vinegar", "balsamic vinegar", "white wine vinegar", "red wine vinegar", "apple cider vinegar", "rice vinegar", "malt vinegar"]),
    ("Mustard", "Condiment", "vegan", None, False, 66, 4.4, 5.3, 4, ["Horseradish", "Vinegar"], ["mustard", "dijon mustard", "wholegrain mustard", "english mustard", "mustard seeds", "mustard powder"]),
    ("Stock & Broth", "Condiment", "non-veg", None, False, 15, 1.5, 1, 0.4, ["Vegetable Stock", "Water"], ["chicken stock", "beef stock", "vegetable stock", "fish stock", "chicken broth", "beef broth", "bouillon", "stock"]),
    ("Wine & Sauce", "Condiment", "vegan", None, False, 85, 0.1, 2.6, 0, ["Stock & Broth", "Vinegar"], ["white wine", "red wine", "mirin", "sake", "sherry", "beer", "ketchup", "mayonnaise", "hot sauce", "sriracha", "harissa", "pesto", "chutney", "curry paste", "green curry paste", "red curry paste"]),
    ("Cumin", "Spice & Herb", "vegan", None, False, 375, 17.8, 44.2, 22.3, ["Coriander", "Caraway"], ["cumin", "cumin seeds", "ground cumin", "jeera"]),
    ("Turmeric", "Spice & Herb", "vegan", None, False, 312, 9.7, 67.1, 3.3, ["Curry Powder"], ["turmeric", "ground turmeric", "turmeric powder", "haldi"]),
    ("Coriander", "Spice & Herb", "vegan", None, False, 23, 2.1, 3.7, 0.5, ["Parsley", "Basil"], ["coriander", "cilantro", "fresh coriander", "ground coriander", "coriander leaves", "coriander seeds"]),
    ("Parsley & Herbs", "Spice & Herb", "vegan", None, False, 36, 3, 6.3, 0.8, ["Coriander", "Basil"], ["parsley", "basil", "oregano", "thyme", "rosemary", "mint", "dill", "chives", "sage", "tarragon", "bay leaf", "bay leaves", "lemongrass", "curry leaves", "mixed herbs", "italian seasoning"]),
    ("Paprika & Spices", "Spice & Herb", "vegan", None, False, 282, 14.1, 53.9, 12.9, ["Cumin", "Chili Pepper"], ["paprika", "smoked paprika", "garam masala", "curry powder", "cinnamon", "nutmeg", "cloves", "cardamom", "star anise", "allspice", "five spice", "fenugreek", "saffron", "sumac", "ras el hanout"]),
    ("Peanut Butter", "Nut & Seed", "vegan", "peanuts", False, 588, 25, 20, 50, ["Almond Butter", "Tahini"], ["peanut butter", "peanuts", "roasted peanuts", "groundnuts"]),
    ("Nuts & Seeds", "Nut & Seed", "vegan", "tree-nuts", False, 579, 21.2, 21.6, 49.9, ["Sunflower Seeds", "Oats"], ["almonds", "ground almonds", "walnuts", "cashews", "cashew nuts", "pine nuts", "pecans", "hazelnuts", "pistachios", "sesame seeds", "tahini", "chia seeds", "flaxseed", "sunflower seeds", "pumpkin seeds"]),
    ("Sugar & Honey", "Sweetener & Baking", "vegan", None, False, 387, 0, 100, 0, ["Maple Syrup", "Dates"], ["sugar", "caster sugar", "brown sugar", "granulated sugar", "icing sugar", "powdered sugar", "honey", "maple syrup", "golden syrup", "treacle", "molasses", "vanilla", "vanilla extract", "baking powder", "baking soda", "bicarbonate of soda", "yeast", "gelatine"]),
    ("Chocolate & Cocoa", "Sweetener & Baking", "veg", "dairy", False, 546, 4.9, 61, 31, ["Carob", "Peanut Butter"], ["chocolate", "dark chocolate", "milk chocolate", "white chocolate", "cocoa", "cocoa powder", "chocolate chips"]),
]

def map_ingredient(raw_name):
    clean = re.sub(r"\s+", " ", (raw_name or "").strip().lower())
    if not clean:
        return None
    # Direct & substring rule match (longer aliases first)
    best = None
    best_len = 0
    for rule in CANONICAL_RULES:
        for alias in rule[10]:
            if clean == alias:
                return rule
            if alias in clean and len(alias) > best_len:
                best = rule
                best_len = len(alias)
    return best

def parse_steps_with_timers(instructions_text):
    raw = re.sub(r"\r\n|\r", "\n", (instructions_text or "").strip())
    # Split on newlines first, then sentences if block is huge
    parts = [p.strip() for p in raw.split("\n") if p.strip()]
    expanded = []
    for p in parts:
        # Remove leading "STEP 1", "1.", etc.
        p = re.sub(r"^(step\s*\d+[:.\-\s]*|\d+[.)]\s*)", "", p, flags=re.IGNORECASE).strip()
        if not p:
            continue
        if len(p) > 220:
            sents = [s.strip() for s in re.split(r"(?<=[.!?])\s+", p) if len(s.strip()) > 12]
            expanded.extend(sents if sents else [p])
        else:
            expanded.append(p)
    expanded = [s for s in expanded if len(s) >= 8][:10]
    if not expanded:
        expanded = ["Prepare ingredients and cook until done."]

    steps = []
    for text in expanded:
        timer = None
        m = re.search(r"(\d+)\s*(?:-\s*\d+\s*)?(minutes?|mins?|hours?|hrs?|seconds?|secs?)\b", text, re.IGNORECASE)
        if m:
            val = int(m.group(1))
            unit = m.group(2).lower()
            if unit.startswith("h"):
                timer = min(7200, val * 3600)
            elif unit.startswith("m"):
                timer = min(5400, val * 60)
            elif unit.startswith("s"):
                timer = min(600, val)
        steps.append({"instruction": text, "timer_seconds": timer})
    return steps

def parse_measure(raw_measure):
    m = (raw_measure or "").strip()
    if not m:
        return 1.0, "unit", 50.0
    num_match = re.match(r"^(\d+(?:\.\d+)?|\d+/\d+)", m)
    qty = 1.0
    unit = m
    if num_match:
        tok = num_match.group(1)
        if "/" in tok:
            a, b = tok.split("/", 1)
            qty = round(float(a) / max(1.0, float(b)), 2)
        else:
            qty = float(tok)
        unit = m[num_match.end():].strip() or "unit"
    unit = unit[:28]
    ul = unit.lower()
    grams = 100.0
    if "kg" in ul:
        grams = qty * 1000
    elif ul == "g" or "gram" in ul:
        grams = qty
    elif "ml" in ul:
        grams = qty
    elif "tbsp" in ul or "tablespoon" in ul:
        grams = qty * 15
    elif "tsp" in ul or "teaspoon" in ul:
        grams = qty * 5
    elif "cup" in ul:
        grams = qty * 180
    elif "oz" in ul:
        grams = qty * 28
    elif "lb" in ul:
        grams = qty * 453
    else:
        grams = max(15.0, min(300.0, qty * 50.0))
    return max(0.25, round(qty, 2)), unit, max(5.0, round(grams, 1))

def fetch_json(url):
    with urllib.request.urlopen(url, timeout=15) as r:
        return json.loads(r.read().decode("utf-8"))

def main():
    meal_ids = []
    seen_ids = set()
    for area in TARGET_AREAS:
        try:
            data = fetch_json("https://www.themealdb.com/api/json/v1/1/filter.php?a=" + urllib.parse.quote(area))
            for m in (data.get("meals") or [])[:10]:
                mid = m["idMeal"]
                if mid not in seen_ids:
                    seen_ids.add(mid)
                    meal_ids.append(mid)
        except Exception as e:
            print("Area fetch error", area, e)
        if len(meal_ids) >= 220:
            break

    print(f"Collected {len(meal_ids)} candidate meal IDs across areas")

    recipes = []
    used_ingredients = {r[0]: r for r in CANONICAL_RULES}
    seen_slugs = set()

    for idx, mid in enumerate(meal_ids):
        try:
            detail = fetch_json(f"https://www.themealdb.com/api/json/v1/1/lookup.php?i={mid}")
            meal = (detail.get("meals") or [None])[0]
            if not meal:
                continue
        except Exception:
            continue

        title = (meal.get("strMeal") or "").strip()
        if not title or len(title) < 3:
            continue
        slug = re.sub(r"[^a-z0-9]+", "-", title.lower()).strip("-")
        if not slug or slug in seen_slugs:
            continue

        region = (meal.get("strArea") or "Global").strip()
        category = (meal.get("strCategory") or "Dinner").strip()
        if category == "Miscellaneous":
            category = "Dinner"
        thumb = (meal.get("strMealThumb") or "").strip()
        if not thumb.startswith("https://"):
            continue

        # Parse ingredients
        ing_entries = {}
        has_meat_fish = False
        has_dairy = False
        has_egg = False
        has_gluten = False
        has_chili = False

        for i in range(1, 21):
            raw_ing = (meal.get(f"strIngredient{i}") or "").strip()
            raw_meas = (meal.get(f"strMeasure{i}") or "").strip()
            if not raw_ing:
                continue
            rule = map_ingredient(raw_ing)
            if rule is None:
                continue
            cname, ccat, cflag, callergen, cstaple, *_ = rule
            qty, unit, grams = parse_measure(raw_meas)

            if cname in ing_entries:
                ing_entries[cname][1] = round(ing_entries[cname][1] + qty, 2)
                ing_entries[cname][3] = round(ing_entries[cname][3] + grams, 1)
            else:
                ing_entries[cname] = [cname, qty, unit, grams, False]

            if cflag == "non-veg":
                has_meat_fish = True
            elif cflag == "egg":
                has_egg = True
            if callergen == "dairy" or ccat == "Dairy":
                has_dairy = True
            if callergen == "gluten":
                has_gluten = True
            if cname == "Chili Pepper":
                has_chili = True

        # Require at least 3 mapped ingredients
        if len(ing_entries) < 3:
            continue

        if category in ("Vegan",) or (not has_meat_fish and not has_egg and not has_dairy):
            diet_type = "vegan"
        elif has_meat_fish or category in ("Beef", "Chicken", "Lamb", "Pork", "Goat", "Seafood"):
            diet_type = "non-veg"
        elif has_egg:
            diet_type = "egg"
        else:
            diet_type = "veg"

        steps = parse_steps_with_timers(meal.get("strInstructions"))
        step_count = len(steps)
        total_timer = sum(s["timer_seconds"] or 0 for s in steps)

        prep_min = max(5, min(30, len(ing_entries) * 2))
        cook_min = max(10, min(75, round(total_timer / 60) if total_timer >= 300 else step_count * 5))
        total_min = prep_min + cook_min

        if step_count <= 4 and total_min <= 30:
            difficulty = "Easy"
        elif step_count <= 7 and total_min <= 60:
            difficulty = "Medium"
        else:
            difficulty = "Hard"

        # Rich tags for intelligent picker
        tags = {diet_type}
        if total_min <= 25:
            tags.add("quick")
        if not has_gluten:
            tags.add("gluten-free")
        if not has_dairy:
            tags.add("dairy-free")
        if has_chili or region in ("Indian", "Mexican", "Thai", "Tunisian"):
            tags.add("spicy")
        if any(k in ing_entries for k in ("Chicken Breast", "Beef", "Pork", "Lamb", "Turkey", "Salmon", "White Fish", "Tuna", "Prawns", "Egg", "Paneer", "Tofu", "Chickpeas", "Lentils")):
            tags.add("high-protein")
        if not any(k in ing_entries for k in ("Rice", "Pasta", "Noodles", "Bread", "Flour", "Potato", "Sugar & Honey")):
            tags.add("low-carb")
        if category in ("Dessert",) or "Sugar & Honey" in ing_entries and "Chocolate & Cocoa" in ing_entries:
            tags.add("sweet")
        else:
            tags.add("savory")
        if category in ("Side", "Starter", "Vegetarian", "Vegan") or len(ing_entries) <= 6:
            tags.add("light")
        else:
            tags.add("comfort-food")
        raw_tags = (meal.get("strTags") or "").split(",")
        for rt in raw_tags:
            rt_clean = re.sub(r"[^a-z0-9\-]+", "-", rt.strip().lower()).strip("-")
            if rt_clean and len(rt_clean) <= 24:
                tags.add(rt_clean)

        desc = f"{region} {category.lower()} dish made with {', '.join(list(ing_entries.keys())[:4])}."
        seen_slugs.add(slug)

        recipes.append({
            "title": title,
            "slug": slug,
            "description": desc,
            "cuisine": region,
            "region": region,
            "category": category,
            "prep_time_min": prep_min,
            "cook_time_min": cook_min,
            "servings": 2 if category in ("Breakfast", "Starter", "Side") else 4,
            "difficulty": difficulty,
            "diet_type": diet_type,
            "dietary_tags": ",".join(sorted(tags)),
            "image_url": thumb,
            "views_count": 15 + ((idx * 7) % 85),
            "steps": steps,
            "ingredients": list(ing_entries.values()),
        })

        if len(recipes) >= 200:
            break

    ingredients_payload = []
    for r in CANONICAL_RULES:
        cname, ccat, cflag, callergen, cstaple, kcal, pro, carbs, fat, subs, aliases = r
        ingredients_payload.append([cname, ccat, kcal, pro, carbs, fat, callergen, cflag, subs, aliases, cstaple])

    OUT_PATH.write_text(
        json.dumps({"ingredients": ingredients_payload, "recipes": recipes}, ensure_ascii=False, indent=2),
        encoding="utf-8",
    )
    print(f"Wrote {len(ingredients_payload)} ingredients and {len(recipes)} recipes to {OUT_PATH}")

if __name__ == "__main__":
    main()
