

  // Récupérer toutes les divs 'historique-link'
  const historiqueLinks = document.querySelectorAll('.historique-link');
  const modalBody = document.getElementById('contenuHistorique');

  historiqueLinks.forEach(link => {
    link.addEventListener('click', function() {
      // Récupérer l'historique depuis data-historique
      const historiqueText = this.getAttribute('data-historique');
      modalBody.textContent = historiqueText;
    });
  });


    let images = document.querySelectorAll('.slider img');
    let index = 0;

    setInterval(() => {
      images[index].classList.remove('active');
      index = (index + 1) % images.length;
      images[index].classList.add('active');
    }, 3000);


        /*  Fonction de L'affichage du menu de L'admine*/
         function aficherMenu() {
           const sidebar=
           document.getElementById('sidebar');
            if (sidebar.style.display==='block'){
             sidebar.style.display='none'
             document.body.style.marginLeft=0;
           }
           else{
            sidebar.style.display='block';
            document.body.style.marginLeft='260px';
           
           
           }
        }
        function fermerSidebar(){
          const sidebar=
           document.getElementById('sidebar');
           sidebar.style.display='none';
           document.body.style.marginLeft=0;
        }

        
  function showSection(sectionId) {
    const accueilDiv = document.getElementById('accueil');
    if (sectionId !== 'accueil') {
      accueilDiv.classList.remove('active');
    }
    // Tu peux gérer les autres sections ici...
    alert("Section '" + sectionId + "' sélectionnée.");
  }

  function toggleAccueil(section_id) {
    let id=section_id
    const accueil = document.getElementById(id);
    accueil.classList.toggle('active');

    // En plus : cacher les sous-sections quand on ferme
    if (!accueil.classList.contains('active')) {
      const subs = document.querySelectorAll('.sud_Section');
      subs.forEach(sub => sub.classList.remove('active-sub'));
    }
  }

  function showSubSection(subId) {
    const allSubs = document.querySelectorAll('.sud_Section');
    allSubs.forEach(sub => sub.classList.remove('active-sub'));
    const current = document.getElementById(subId);
    if (current) current.classList.add('active-sub');
  }
           

  function affichage(idSection) {
  const section = document.getElementById(idSection);
  if (!section) {
    console.error("Section introuvable : " + idSection);
    return;
  }
  // Toggle display between 'none' and 'block'
  if (section.style.display === "none" || section.style.display === "") {
    section.style.display = "block";
  } else {
    section.style.display = "none";}
  }


  document.addEventListener('DOMContentLoaded', () => {
  const modalElement = document.getElementById('ajouterProduit');
  const toggleBtn = document.getElementById('toggleModalBtn');
  
  // Créer une instance Bootstrap Modal
  const modal = new bootstrap.Modal(modalElement);
  
  let isShown = false; // état du modal

  toggleBtn.addEventListener('click', () => {
    if (!isShown) {
      modal.show();
      isShown = true;
    } else {
      modal.hide();
      isShown = false;
    }
  });

  // Mettre à jour l'état quand modal est caché par un autre moyen (bouton fermeture, clic hors modal, etc.)
  modalElement.addEventListener('hidden.bs.modal', () => {
    isShown = false;
  });
});


  