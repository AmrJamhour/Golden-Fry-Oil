const menuOpenButton =document.querySelector("#menu-open-button");
const navLinks =document.querySelectorAll(".nav-menu .nav-link");
const menuCloseButton =document.querySelector("#menu-close-button");
menuOpenButton.addEventListener("click",() => {

    document.body.classList.toggle("show-mobile-menu")
});

menuCloseButton.addEventListener("click",() => menuOpenButton.click());

navLinks.forEach(link => {
    link.addEventListener("click",()=>menuOpenButton.click())
});



const swiper = new Swiper('.slider-wrapper', {
    loop: true,
    grabCursor:true,
    spaceBetween:25,

  

    pagination: {
      el: '.swiper-pagination',
      clickable:true,
      dynamicBullets:true,
    },
  

    navigation: {
      nextEl: '.swiper-button-next',
      prevEl: '.swiper-button-prev',
    },
    breakpoints:{
        0:{
            slidesPerView: 1
        },
        768:{
            slidesPerView: 2
        },
        1024:{
            slidesPerView: 3
        }
    }
  });

  document.querySelector('.user-dropdown button').addEventListener('click', function () {
    window.location.href = 'logout.html';
  });

  function toggleDropdown(event) {
    event.preventDefault();
    const dropdown = document.getElementById("userDropdown");
    dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
  }

  function logout() {
    fetch('logout.php')
        .then(response => {
            if (response.ok) {
                window.location.href = 'logout.html';
            }
        })
        .catch(error => {
            console.error('Logout error:', error);
        });
}
  