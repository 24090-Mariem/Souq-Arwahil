<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>

    
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
    }

    body {
      background-color:#fff8f0;
    
    }

    header {
      border-top-left-radius: 20px;
      border-top-right-radius: 20px;
      flex-wrap: wrap;
      gap: 5px;
      background-color:#fff8f0;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 10px;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    } 
    #logo_header {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    #logo_header img {
      width: 80px;
      height: auto;
    }

    #nom_app {
      font-size: 24px;
      color: #7B3F00;
      font-weight: bold;
      font-family: 'Georgia', serif;
      text-shadow: 1px 1px 1px rgba(0, 0, 0, 0.1);
      text-transform: uppercase;
    }

     

    .bar_recherche_header {
      display: flex;
      gap: 0;
      align-items: center;
      
      background-color: #fff;
      width: 600px;
      height: 40px;
      border:rgba(6, 3, 0, 0.83);
      /*border: 1px solid #ccc;*/
      border-top-right-radius: 10px;
      border-top-left-radius: 10px;
     border-bottom-left-radius: 10px;
      font-size: 16px;
    }
     
    #btn_recherche_header{
      background-color:#7B3F00;
      border-radius: 2px;
      padding: 5px;
      border: none;
      border-top-right-radius: 10px;
      
    }#bar_recherche_header{
      outline: none;
      width: 580px;
      height: 39px;
      padding: 5px 15px;
      border:none;
      background-color: #fff;
     border-top-left-radius: 10px;
     border-bottom-left-radius: 10px;
     box-shadow: 0 8px 15px rgba(122, 58, 1, 0.93);
      
      transition: box-shadow 0.3s ease;

    }  
    

    #logo_recherche {
      width: 20px;
      height: 25px;
      cursor: pointer;
    }

    #icons {
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .icon {
      width: 28px;
      height: 28px;
      cursor: pointer;
      transition: transform 0.2s ease-in-out;
    }

    .icon:hover {
      transform: scale(1.1);
    }

    nav.categorie_bar {
      display: flex;
      flex-wrap: wrap;
      gap: 2px;
      
      padding: 9px 9px;
      background-color: #fff;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
    }
    
    .link_categories {
       text-align: center;
      background-color: #7B3F00;
      color: white;
      cursor: pointer;
      text-decoration: none;
      padding: 8px 10px;
      border-radius: 4px;
      font-weight: bold;
      font-size: 10px;
      transition: all 0.2s ease-in-out;
    }.flex_grow{
           flex-grow:1;
    }

    .link_categories:hover {
      background-color: white;
      color: #2f1a03;
      font-size: 14px;
      border: 1px solid black;
      
    }
    .link_categories img{
      width: 25px;
      height:20px;
    }#image_list_categori:hover{
      content: url('uploads/list.png');
       width: 55px;
       height:45px;
    }

     .produits,.produits_vendeur{

            padding: 30px;
            margin:0;
            font-family: sans-serif;
            background-color: #fff8f0;
            }

            .grid {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
            justify-content: center;
      
            
            }

            
            .item {
              
            display: flex;
            flex-direction: column;
            justify-content: space-between; 
            height: 250px; 
            padding: 7px;
            border: 1px solid #ccc;
            background-color: #ffffff;                                                                                                                                                                                                                                                       
            text-align: center;
            border: 1px solid #ccc;
             
            width: 150px;
            /*align-items: center;*/
            }


            .item img {
            width: 130px;
            height: 140px;
            max-height: 200px;
            object-fit: cover;
            padding : 1px;
            display: block;
            margin: 3px;
            border-radius: 5px;
            }

    </style>
</head>
<body>
   <header>
      <img src="uploads/logo.jpg" class="mb-3" style="max-width: 80px;" alt="Logo">
       <H1><CENTER> #ERRAWAHIL...</CENTER></h1>
      <a  href="index.php"><img src="uploads/rotate-left.png" class="mb-3" style="max-width: 20px; height:20px " alt="retourner"></a></div>
    </header>
  
  <main class="produits">
  <div class="grid">
      <div class="item">
        <img src="uploads/DR2.JPG" alt="">
          <p>
          <b>ELBEDIL</b><br>
           <small>Bijoux Mortan classiques faits à la main</small>
          </p>          
      </div>
      <div class="item">
        <img src="uploads/ML1.jpg" alt="">
        <p>
          <b>TIGIYA </b><br>
          <small>Un mélange de Mihafa et Jupe</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/SG5.jpeg" alt="">
        <p><b>
          ESSIG </b><br><small>Jeu de bâtons populaire</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/6bg2.jpeg" alt="">
        <p><b>
          ETTBAG</b> <br><small>Pour préparer certains repas traditionnels</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/DR3.jpg" alt="">
        <p><b>
          DEYRA </b><br><small>Bijoux Mortan classiques</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/6bg3.jpeg" alt="">
        <p><b>
          RBIAA </b><br><small>Panier fait de feuilles de palmier</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/DRA2.jpg" alt="">
         <p><b>
          DERAA</b><br><small>Vêtements mauritaniens pour hommes</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/DR4.jpeg" alt="">
         <p><b>
          DEYRA </b><br><small>Bijoux traditionnels en argent</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/vetm.jpg" alt="">
         <p><b>
          NILE</b><br><small>Exprime l'authenticité des Mauritaniens</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/SG4.jpeg" alt="">
         <p><b>
          ESSIG </b><br><small>Jeu de bâtons populaire</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/wsd2.jpeg" alt="">
         <p><b>
          ZARBIYA</b><br><small>Couvre-lit traditionnel brodé de fils</small>
        </p> 
      </div>
      <div class="item">
        <img src="uploads/ML3.jpg" alt="">
         <p><b>
          MELEHFA</b><br><small>Melhava Simple traditionnel</small>
        </p>
        
      </div>
      <div class="item">
        <img src="uploads/DRA3.jpg"
        alt="">
         <p><b>
          DERAA </b><br><small>Vêtements mauritaniens pour hommes</small>
        </p>
        
      </div>
      <div class="item">
        <img src="uploads/wsd.jpeg" alt="">
        <p><b>
          SERMIYA</b> <br><small>Oreiller en laine</small>
        </p> 
      </div>
      <div class="item">
        <img src="uploads/6bg.jpeg" alt=""><p><b>
         ETTBAG</b> <br><small>Pour préparer certains repas traditionnels</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/3RS1.jpg" alt="">
        <p><b>
          LEAROUS</b><br><small>Décorations de tête pour les mariées</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/DRA1.jpg"  alt=""> 
        <p><b>
          DERRAA</b><br><small>Vêtements mauritaniens pour hommes</small>
        </p>
        
      </div>
      <div class="item">
        <img src="uploads/SG.jpeg"    alt="">
         <p><b>
          ESSIG</b><br><small>Jeu de bâtons populaire</small>
        </p>
        
      </div>
      <div class="item">
        <img src="uploads/lbs.jpeg"   alt="">
         <p><b>
          JERTEYLA</b><br><small>Sac de fournitures pour la maison</small>
        </p>
        
      </div>
      <div class="item">
        <img src="uploads/ardi.jpg"  alt=""> 
        <p><b>
          ARDIN</b><br><small>Un instrument de musique fait de peau</small>
        </p>
        
      </div>
      <div class="item">
        <img src="uploads/6abl.jpg" alt="">
         <p><b>
        TABLE</b><br><small>Table en argent faite à la main</small>
        </p>
      </div>
      <div class="item">
        <img src="uploads/b5.jpg" alt="">
         <p><b>
          BAKHARRA</b><br><small>Utilisé pour l'encens</small>
        </p>
        
      </div>
      <div class="item">
        <img src="uploads/lma3.jpg"  alt="">
         <p><b>
          MAAIN</b><br><small>Outils de préparation du thé mauritanien</small>
        </p>
        
      </div>
      <div class="item">
        <img src="uploads/SG2.jpeg" alt="">
         <p><b>
          ESSIG</b><br><small>Jeu de bâtons populaire</small>
        </p>
        
      </div>
    </div>
 
 
</main>
</body>
</html>