<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Můj Magic Projekt</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #1e1e1e; color: #f1f1f1; margin: 0; padding: 0; transition: background-color 0.3s, color 0.3s; }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        
        nav { background-color: #111; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #d9534f; transition: background-color 0.3s; }
        .logo { font-size: 1.2rem; font-weight: 900; color: #d9534f; letter-spacing: 2px; }
        .nav-links { display: flex; align-items: center; }
        nav a { color: #ccc; text-decoration: none; margin-left: 15px; font-weight: bold; text-transform: uppercase; font-size: 0.9rem; }
        nav a:hover { color: #d9534f; }

        .karty-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; margin-top: 30px; }
        
        .karta { background-color: #2b2b2b; border: 1px solid #444; border-radius: 10px; padding: 15px; display: flex; flex-direction: column; box-shadow: 0 5px 15px rgba(0,0,0,0.5); transition: background-color 0.3s; }
        .karta img { width: 100%; border-radius: 6px; margin-bottom: 15px; }
        .karta h3 { margin: 0 0 10px 0; font-size: 1.3rem; color: #fff; }
        .karta p { margin: 0 0 15px 0; color: #bbb; font-size: 0.9rem; }

        input { width: 100%; padding: 10px; margin-bottom: 10px; border: 1px solid #555; background: #222; color: #fff; border-radius: 5px; }
        button { width: 100%; padding: 10px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 1px; }
        
        .btn-prejmenovat { background-color: #0275d8; color: white; margin-bottom: 15px; }
        .btn-odstranit { background-color: #d9534f; color: white; }
        .form-odstranit { margin-top: auto; }
        
        footer { text-align: center; padding: 20px; margin-top: 50px; border-top: 1px solid #333; color: #666; font-size: 0.9rem; }

        body.light-mode { background-color: #f4f4f9; color: #333; }
        body.light-mode nav { background-color: #fff; border-bottom: 3px solid #0275d8; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        body.light-mode nav a { color: #555; }
        body.light-mode nav a:hover { color: #0275d8; }
        body.light-mode .karta { background-color: #fff; border: 1px solid #ddd; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        body.light-mode .karta h3 { color: #222; }
        body.light-mode .karta p { color: #666; }
        body.light-mode input { background: #fff; color: #333; border: 1px solid #ccc; }
        body.light-mode .karta div[style*="background: #1e1e1e"] { background-color: #f4f4f9 !important; color: #333 !important; }
        body.light-mode .karta pre { background-color: #fff !important; color: #333 !important; border-color: #ccc !important; }
        body.light-mode .karta strong[style*="color: #888"] { color: #555 !important; }
        
        body.light-mode div[style*="background-color: #2b2b2b"] { background-color: #fff !important; border-color: #ddd !important; }
        body.light-mode div[style*="background-color: #2b2b2b"] h3 { color: #222 !important; border-bottom-color: #eee !important; }
        body.light-mode label { color: #555 !important; }
        body.light-mode input { background-color: #fff !important; color: #333 !important; border-color: #ccc !important; }
        
        #theme-toggle { width: auto; padding: 5px 15px; margin-left: 20px; background-color: transparent; border: 1px solid #888; color: inherit; border-radius: 20px; font-size: 0.8rem; }
        #theme-toggle:hover { background-color: rgba(255,255,255,0.1); }
        body.light-mode #theme-toggle { border-color: #ccc; }
        body.light-mode #theme-toggle:hover { background-color: rgba(0,0,0,0.05); }
    </style>
</head>
<body>
    <nav>
        <div class="logo">MTG DATABÁZE</div>
        <div class="nav-links">
            <a href="index.php">Domů</a>
            <a href="hledat.php">Hledat karty</a>
            <a href="deck.php">Můj balíček</a>
            <a href="kocky.php">Kočky</a>
            <button id="theme-toggle" onclick="prepniRezim()">☀️ Světlý režim</button>
        </div>
    </nav>

    <script>
        function prepniRezim() {
            const body = document.body;
            body.classList.toggle('light-mode');
            
            const isLight = body.classList.contains('light-mode');
            document.getElementById('theme-toggle').innerHTML = isLight ? '🌙 Tmavý režim' : '☀️ Světlý režim';
            localStorage.setItem('vzhled', isLight ? 'svetly' : 'tmavy');
        }

        window.onload = () => {
            if (localStorage.getItem('vzhled') === 'svetly') {
                document.body.classList.add('light-mode');
                document.getElementById('theme-toggle').innerHTML = '🌙 Tmavý režim';
            }
        };
    </script>

    <main class="container">