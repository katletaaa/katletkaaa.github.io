// ===== СКРЫТИЕ СООБЩЕНИЙ =====
document.addEventListener('DOMContentLoaded', function() {
    // Скрываем сообщения через 3 секунды
    setTimeout(() => {
        const message = document.querySelector('.message');
        if (message) {
            message.style.transition = 'opacity 0.5s';
            message.style.opacity = '0';
            setTimeout(() => {
                if (message && message.parentNode) {
                    message.remove();
                }
            }, 500);
        }
    }, 3000);
    
    // слайдер
    startSlider();
});

// ===== МОДАЛЬНОЕ ОКНО =====
function openModal(imageUrl, altText) {
    if (!imageUrl) {
        alert('Фото не загружено');
        return;
    }
    
    const modal = document.getElementById('photoModal');
    const modalImg = document.getElementById('modalImage');
    
    if (modal && modalImg) {
        modal.style.display = 'block';
        modalImg.src = imageUrl;
        modalImg.alt = altText;
        document.body.style.overflow = 'hidden';
    }
}

function closeModal() {
    const modal = document.getElementById('photoModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Закрытие по ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeModal();
    }
});

// ===== ПОДТВЕРЖДЕНИЕ УДАЛЕНИЯ =====
function confirmDelete(carId) {
    if (confirm('Удалить автомобиль из коллекции?')) {
        window.location.href = '?delete=' + carId;
    }
}

// ===== СЛАЙДЕР =====
function startSlider() {
    const slider = document.querySelector('.slider');
    const slides = document.querySelectorAll('.slide');
    const prevBtn = document.querySelector('.prev-button');
    const nextBtn = document.querySelector('.next-button');
    const container = document.querySelector('.slider-container');
    
    if (!slider || !slides.length) return;
    
    let currentIndex = 0;
    let isHovered = false;
    let timer;
    
    const show = i => {
        currentIndex = i;
        slider.style.transform = `translateX(-${i * slider.clientWidth}px)`;
    };
    
    const next = () => show((currentIndex + 1) % slides.length);
    const prev = () => show((currentIndex - 1 + slides.length) % slides.length);
    
    const start = () => {
        clearInterval(timer);
        timer = setInterval(() => !isHovered && next(), 3000);
    };
    
    if (container) {
        container.addEventListener('mouseenter', () => isHovered = true);
        container.addEventListener('mouseleave', () => isHovered = false);
    }
    
    if (prevBtn) prevBtn.addEventListener('click', () => { prev(); start(); });
    if (nextBtn) nextBtn.addEventListener('click', () => { next(); start(); });
    
    window.addEventListener('resize', () => show(currentIndex));
    
    show(0);
    start();
}