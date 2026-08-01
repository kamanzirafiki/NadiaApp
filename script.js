/* ---------- COVER OPEN ---------- */
const cover = document.getElementById('cover');
const openBtn = document.getElementById('openBtn');
document.body.style.overflow = 'hidden';
oopenBtn.addEventListener('click', () => {
  cover.classList.add('open');
  document.body.style.overflow = 'auto';
  playHeroEntrance();
  startMusic();
});


/* ---------- SCROLL PROGRESS ---------- */
const progress = document.getElementById('progress');
const invitationEl = document.getElementById('invitation');
window.addEventListener('scroll', () => {
  const h = document.documentElement;
  const scrolledFrac = h.scrollTop / (h.scrollHeight - h.clientHeight);
  const clamped = Math.max(0, Math.min(1, scrolledFrac || 0));
  const cardWidth = invitationEl.getBoundingClientRect().width;
  progress.style.width = (clamped * cardWidth) + 'px';
});

/* ---------- HERO ENTRANCE ---------- */
function playHeroEntrance(){
  document.querySelectorAll('.hero-anim').forEach((el, i) => {
    setTimeout(() => el.classList.add('in'), 150 + i * 220);
  });
}

/* ---------- GSAP: SCROLL ANIMATIONS ---------- */
if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
  gsap.registerPlugin(ScrollTrigger);
  gsap.utils.toArray('.reveal').forEach((el) => {
    gsap.to(el, {
      opacity:1, y:0, duration:1.8, ease:'power1.out',
      scrollTrigger:{ trigger:el, start:'top 88%', toggleActions:'play none none none' }
    });
  });
  gsap.utils.toArray('.timeline-item').forEach((el, i) => {
    gsap.set(el, {opacity:0, y:16});
    gsap.to(el, {
      opacity:1, y:0, duration:0.9, ease:'power2.out', delay:(i % 5) * 0.06,
      scrollTrigger:{ trigger:el, start:'top 92%', toggleActions:'play none none none' }
    });
  });
} else {
  document.querySelectorAll('.reveal, .timeline-item').forEach(el => {
    el.style.opacity = '1';
    el.style.transform = 'none';
  });
}

/* ---------- MUSIC TOGGLE ---------- */
const musicBtn = document.getElementById('musicToggle');
const musicIcon = document.getElementById('musicIcon');
const bgMusic = document.getElementById('bgMusic');
let playing = false;

function setPlayingUI(isPlaying) {
  playing = isPlaying;
  musicBtn.classList.toggle('playing', playing);
  musicBtn.setAttribute('aria-pressed', playing);
  musicIcon.textContent = playing ? '❙❙' : '♪';
}

function startMusic() {
  bgMusic.play().then(() => setPlayingUI(true)).catch(() => {
    setPlayingUI(false);
  });
}

musicBtn.addEventListener('click', () => {
  if (playing) {
    bgMusic.pause();
    setPlayingUI(false);
  } else {
    startMusic();
  }
});

/* ---------- COUNTDOWN ---------- */
const weddingDate = new Date('2026-09-05T10:00:00').getTime();
function updateCountdown() {
  const now = Date.now();
  const diff = weddingDate - now;
  if (diff <= 0) {
    ['cd-days','cd-hours','cd-mins','cd-secs'].forEach(id => document.getElementById(id).textContent = '0');
    return;
  }
  document.getElementById('cd-days').textContent = Math.floor(diff / 86400000);
  document.getElementById('cd-hours').textContent = Math.floor((diff % 86400000) / 3600000);
  document.getElementById('cd-mins').textContent = Math.floor((diff % 3600000) / 60000);
  document.getElementById('cd-secs').textContent = Math.floor((diff % 60000) / 1000);
}
updateCountdown();
setInterval(updateCountdown, 1000);

/* ---------- VENUE TABS ---------- */
const venueTabs = document.querySelectorAll('.venue .tab-btn');
const venuePanes = document.querySelectorAll('.venue-pane');
venueTabs.forEach(btn => {
  btn.addEventListener('click', () => {
    venueTabs.forEach(b => { b.classList.remove('active'); b.setAttribute('aria-selected','false'); });
    btn.classList.add('active');
    btn.setAttribute('aria-selected','true');
    venuePanes.forEach(p => p.classList.toggle('active-pane', p.dataset.paneContent === btn.dataset.pane));
  });
});

/* ---------- SCHEDULE TABS ---------- */
const scheduleTabs = document.querySelectorAll('.schedule-tabs .tab-btn');
const programBlocks = document.querySelectorAll('.program-block');
scheduleTabs.forEach(btn => {
  btn.addEventListener('click', () => {
    scheduleTabs.forEach(b => { b.classList.remove('active'); b.setAttribute('aria-selected','false'); });
    btn.classList.add('active');
    btn.setAttribute('aria-selected','true');
    programBlocks.forEach(p => p.classList.toggle('active-program', p.dataset.programContent === btn.dataset.program));
  });
});

/* ---------- SWIPER GALLERY + LIGHTBOX ---------- */
if (typeof Swiper !== 'undefined') {
  new Swiper('.gallery-swiper', {
    loop: true,
    centeredSlides: true,
    slidesPerView: 1,
    autoplay: { delay: 3200, disableOnInteraction: false },
    pagination: { el: '.swiper-pagination', clickable: true },
    navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
  });
}
const lightbox = document.getElementById('lightbox');
const lightboxImg = document.getElementById('lightboxImg');
document.querySelectorAll('.gallery-swiper .swiper-slide img').forEach(img => {
  img.addEventListener('click', () => {
    lightboxImg.src = img.src;
    lightbox.classList.add('show');
  });
});
document.getElementById('lightboxClose').addEventListener('click', () => lightbox.classList.remove('show'));
lightbox.addEventListener('click', (e) => { if (e.target === lightbox) lightbox.classList.remove('show'); });

/* ---------- GUEST STEPPER ---------- */
const guestsInput = document.getElementById('guests');
const guestMinus = document.getElementById('guestMinus');
const guestPlus = document.getElementById('guestPlus');
const GUEST_MIN = 1;
const GUEST_MAX = 10;
guestMinus.addEventListener('click', () => {
  const next = Math.max(GUEST_MIN, parseInt(guestsInput.value || '1', 10) - 1);
  guestsInput.value = next;
});
guestPlus.addEventListener('click', () => {
  const next = Math.min(GUEST_MAX, parseInt(guestsInput.value || '1', 10) + 1);
  guestsInput.value = next;
});

/* ---------- RSVP: SAVE ---------- */
const rsvpForm = document.getElementById("rsvpForm");

rsvpForm.addEventListener("submit", async (e)=>{

    e.preventDefault();

    const data = {
        name: document.getElementById("rsvpName").value.trim(),
        countryCode: document.getElementById("rsvpCountry").value,
        phone: document.getElementById("rsvpPhone").value.trim(),
        email: document.getElementById("rsvpEmail").value.trim(),
        attend: document.querySelector('input[name="attend"]:checked').value,
        guests: document.getElementById("guests").value,
        message: document.getElementById("rsvpMsg").value.trim()
    };

    try{

        const response = await fetch("api/rsvp.php",{

            method:"POST",

            headers:{
                "Content-Type":"application/json"
            },

            body:JSON.stringify(data)

        });

        const result = await response.json();

        if(result.success){

            // Custom message and toast type based on attendance
            let toastType = "success";
            let msg = "Thank you! We can't wait to celebrate with you!";
            if (data.attend === 'no') {
                toastType = "warning";  // Use warning (orange/amber) for decline
                msg = "Thank you for letting us know. We'll miss you";
            }
            showToast(toastType, msg);

            rsvpForm.reset();
            document.getElementById("guests").value = 1;

        }else{

            showToast("error", result.message || "Something went wrong. Please try again.");

        }

    }catch(error){

        showToast("error", "Unable to send RSVP. Please check your connection and try again.");

    }

});

/* ---------- TOAST NOTIFICATIONS ---------- */
const TOAST_ICONS = {
  success: '<svg aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.5 11.5 11 14l4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path></svg>',
  error: '<svg aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 9-6 6m0-6 6 6m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path></svg>',
  warning: '<svg aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M4.5 21h15a1.5 1.5 0 0 0 1.3-2.25L13.3 4.5a1.5 1.5 0 0 0-2.6 0L3.2 18.75A1.5 1.5 0 0 0 4.5 21z"/></svg>'
};

function showToast(type, text, duration = 4500) {
  const container = document.getElementById("toastContainer");
  if (!container) { alert(text); return; }

  const li = document.createElement("li");
  li.className = `toast-item ${type}`;
  li.innerHTML = `
    <div class="toast-icon">${TOAST_ICONS[type] || TOAST_ICONS.success}</div>
    <div class="toast-text">${text}</div>
    <div class="toast-close" role="button" aria-label="Dismiss notification">
      <svg aria-hidden="true" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 17.94 6M18 18 6.06 6"></path></svg>
    </div>
    <div class="toast-progress" style="animation-duration:${duration}ms"></div>
  `;

  const dismiss = () => {
    li.classList.add("hide");
    li.addEventListener("animationend", () => li.remove(), { once: true });
  };

  li.querySelector(".toast-close").addEventListener("click", dismiss);
  const timer = setTimeout(dismiss, duration);
  li.addEventListener("mouseenter", () => clearTimeout(timer));

  container.appendChild(li);
}
