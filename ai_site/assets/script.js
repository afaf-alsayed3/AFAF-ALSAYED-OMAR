// كل الأقسام في البحث
const sections = document.querySelectorAll('main section');
const search = document.querySelector('#search');

// إظهار قسم واحد أو الكل
document.querySelectorAll('[data-show]').forEach(btn => btn.addEventListener('click', () => {
    search.value = '';
    document.querySelector('#empty').hidden = true;
    sections.forEach(s => s.hidden = btn.dataset.show !== 'all' && s.id !== btn.dataset.show);
    document.querySelector('main').scrollIntoView();
}));

// البحث: نُبقي الأقسام التي تحتوي الكلمة
search.addEventListener('input', () => {
    const word = search.value.trim().toLowerCase();
    let found = 0;
    sections.forEach(s => {
        s.hidden = !s.textContent.toLowerCase().includes(word);
        if (!s.hidden) found++;
    });
    document.querySelector('#empty').hidden = found > 0;
});

// الوضع الليلي
document.querySelector('#theme').addEventListener('click', () => document.body.classList.toggle('dark'));

// عدّاد أحرف التعليق (textContent آمن، لا ينفّذ أي كود)
const area = document.querySelector('textarea');
area.addEventListener('input', () => document.querySelector('#count').textContent = area.value.length + ' / 500');
