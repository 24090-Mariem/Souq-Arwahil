#sidebar{
              display: none;
              position: fixed;
              top: 0;
              left: 0;
              width:250px;
              height:100%;
              background-color: #fff;
              border-top-left-radius: 10px;
              border-top-right-radius: 0px;
              color: #7B3F00;
              z-index: 1000;
              padding: 0px;
              box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
              transition: all 0.3s ease;
            
            } 
   


#header_fenaiter {
      height: 90px;
  position: relative;
  background-color:rgb(90, 48, 3);
  color: white;
  padding-left:12px ;
  padding-bottom:12px ;
  padding-top:5px ;
  margin-bottom: 10px;
  
  font-family: 'Segoe UI', sans-serif;
  border-top-left-radius: 10px;
  border-top-right-radius: 0px;
}

#header_fenaiter p {
  margin:15px;
  font-size: 28px;
  font-weight: bold;
}

/* Bouton "X" minimal en haut à droite */
#header_fenaiter button {
  position: absolute;
  top: 0px;
  right: 0px;
  background: none;
  border: none;
  color: white;
  font-size: 28px;
  font-weight: bold;
  cursor: pointer;
  padding: 0;
  line-height: 1;
  transition: color 0.2s ease;
}

#header_fenaiter button:hover {
  color: #ffcccc;
}

    /* Menu principal */
.menu_getions ul li {
  padding: 12px 15px;
  background-color: #f0f0f0;
  font-weight: bold;
  border-radius: 8px;
  cursor: pointer;
  margin-bottom: 8px;
  transition: background 0.3s;
}

.menu_getions ul li:hover {
  background-color: #d0d0d0;
}

/* Sous-menu de Accueil */
.stylechoix ul li {
  padding: 4px 8px;
  background-color: #ffffff;
  font-size: 13px;
  font-weight: normal;
  color:black;
  border-left: 3px solid #2f1a03;
  margin: 4px 0 4px 8px;
  border-radius: 4px;
  cursor: pointer;
  transition: background-color 0.3s;
}

.stylechoix ul li:hover {
  background-color: #eaf4ff;
}

    

    .sidebar_Content {
      margin-top: 10px;
    }

    .saision_active {
      display: none;
    }

    .saision_active.active {
      display: block;
      margin-top: 10px;
    }

    .saision_active ul {
      list-style: none;
      padding-left: 0;
    }

    .saision_active ul li {
      padding: 8px;
      background: #eee;
      border-radius: 5px;
      margin: 5px 0;
      cursor: pointer;
    }

    .sud_Section {
      display: none;
      background: #f6f6f6;
      margin: 10px 0;
      padding: 10px;
      border-left: 4px solid #007BFF;
      border-radius: 6px;
    }

    .sud_Section h3 {
      margin: 0;
      font-size: 16px;
    }

    .active-sub {
      display: block !important;
    }


    .formulaire-global {
            max-width: 500px;
            margin: 0 auto;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
            padding: 1.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
        }
        .erreur {
            color: red;
            font-size: 0.875em;
        }
  