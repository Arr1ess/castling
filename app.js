(() => {
  'use strict';

  const $ = (selector) => document.querySelector(selector);
  const $$ = (selector) => Array.from(document.querySelectorAll(selector));
  const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ------------------------------------------------------------------ *
   *  Абонементы: табы по числу уроков. Все карточки (обе длительности,
   *  25 и 55 минут) отрисованы сервером из матрицы $PRICES в config.php;
   *  JS только переключает видимую панель. Без JavaScript видны все
   *  панели сразу.
   * ------------------------------------------------------------------ */
  function subscriptionWord(lessons) {
    return lessons === 4 ? `${lessons} урока` : `${lessons} уроков`;
  }

  const packageTabs = $$('.package-tabs [data-package]');

  function selectPackage(button) {
    packageTabs.forEach((tab) => {
      const selected = tab === button;
      tab.setAttribute('aria-selected', String(selected));
      tab.tabIndex = selected ? 0 : -1;
      const panel = document.getElementById(tab.getAttribute('aria-controls'));
      if (panel) panel.hidden = !selected;
    });
  }

  packageTabs.forEach((button, index) => {
    button.addEventListener('click', () => selectPackage(button));
    button.addEventListener('keydown', (event) => {
      let nextIndex;
      if (event.key === 'ArrowRight') nextIndex = (index + 1) % packageTabs.length;
      else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + packageTabs.length) % packageTabs.length;
      else if (event.key === 'Home') nextIndex = 0;
      else if (event.key === 'End') nextIndex = packageTabs.length - 1;
      else return;

      event.preventDefault();
      packageTabs[nextIndex].focus();
      selectPackage(packageTabs[nextIndex]);
    });
  });

  const selectedPackageTab = packageTabs.find((tab) => tab.getAttribute('aria-selected') === 'true');
  if (selectedPackageTab) selectPackage(selectedPackageTab);

  const programs = {
    start: {
      label: 'ДЛЯ НАЧИНАЮЩИХ',
      title: ['Подружиться с фигурами.', 'Полюбить саму игру.'],
      text: 'Знакомимся с доской через истории и небольшие задачи. Уже на первых занятиях собираем знания в настоящую партию.',
      list: ['Как ходят фигуры и чем они отличаются', 'Шах, мат и первые тактические приёмы', 'Первые партии с поддержкой тренера'],
      // TODO: нужны данные от владельца: результат программы «С нуля»
      result: null, // [[РЕЗУЛЬТАТ_УРОВНЯ_1]]
      note: 'Всё начинается с интереса',
      caption: 'Каждый мастер когда-то начинал с правил.',
      alt: 'Пешка с карандашом изучает шахматную книгу'
    },
    growth: {
      label: 'ДЛЯ ТЕХ, КТО ЗНАЕТ ПРАВИЛА',
      title: ['Видеть больше возможностей.', 'Играть осознанно.'],
      text: 'Учимся строить планы, замечать угрозы и находить красивые комбинации. Разбираем свои партии и понимаем, что можно сделать лучше.',
      list: ['Двойной удар, связка и другие приёмы', 'Принципы дебюта и борьба за центр', 'План игры и основы эндшпиля'],
      result: null,
      note: 'А что, если пойти иначе?',
      caption: 'Видим связи. Находим идеи. Выбираем свой ход.',
      alt: 'Задумчивый конь ищет комбинацию за шахматной доской'
    },
    sport: {
      label: 'ДЛЯ УВЕРЕННЫХ ИГРОКОВ',
      title: ['Понимать глубже.', 'Бороться до конца.'],
      text: 'Работаем над конкретными трудностями, рассчитываем варианты и готовимся к соревновательной игре. Каждая партия становится материалом для роста.',
      list: ['Индивидуальный разбор сыгранных партий', 'Расчёт вариантов и сложные окончания', 'Работа со временем и подготовка к турнирам'],
      result: null,
      note: 'Твоя следующая победа',
      caption: 'Тренируем точность, выдержку и характер.',
      alt: 'Ладья с кубком рядом с шахматными часами'
    }
  };

  const programTabs = $$('[data-program]');

  function selectProgram(button) {
    const level = button.dataset.program;
    const program = programs[level];
    if (!program) return;

    programTabs.forEach((tab) => {
      const selected = tab === button;
      tab.setAttribute('aria-selected', String(selected));
      tab.tabIndex = selected ? 0 : -1;
    });

    $('#program-panel').setAttribute('aria-labelledby', button.id);
    $('#program-label').textContent = program.label;
    $('#program-title').replaceChildren(...program.title.flatMap((line, index) =>
      index ? [document.createElement('br'), document.createTextNode(line)] : [document.createTextNode(line)]
    ));
    $('#program-text').textContent = program.text;
    $('#program-list').replaceChildren(...program.list.map((text) => {
      const item = document.createElement('li');
      item.textContent = text;
      return item;
    }));

    const resultEl = $('#program-result');
    if (resultEl) {
      if (program.result) {
        resultEl.textContent = `Результат: ${program.result}`;
        resultEl.hidden = false;
      } else {
        resultEl.hidden = true;
      }
    }

    $('.program-art').dataset.level = level;
    $('#program-illustration').className = `scene scene-program scene-${level}`;
    $('#program-illustration').setAttribute('aria-label', program.alt);
    $('#program-art-note').textContent = program.note;
    $('#program-art-caption').textContent = program.caption;
  }

  programTabs.forEach((button, index) => {
    button.addEventListener('click', () => selectProgram(button));
    button.addEventListener('keydown', (event) => {
      let nextIndex;
      if (event.key === 'ArrowRight') nextIndex = (index + 1) % programTabs.length;
      else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + programTabs.length) % programTabs.length;
      else if (event.key === 'Home') nextIndex = 0;
      else if (event.key === 'End') nextIndex = programTabs.length - 1;
      else return;

      event.preventDefault();
      programTabs[nextIndex].focus();
      selectProgram(programTabs[nextIndex]);
    });
  });

  function setAudience(value, { scroll = false } = {}) {
    if (!['children', 'adults'].includes(value)) return;
    $$('[data-audience]').forEach((button) => {
      const active = button.dataset.audience === value;
      button.classList.toggle('active', active);
      button.setAttribute('aria-pressed', String(active));
    });

    if (scroll) goToTrial();
  }

  $$('[data-audience]').forEach((button) => {
    button.addEventListener('click', () => setAudience(button.dataset.audience, { scroll: true }));
  });

  const menuToggle = $('.menu-toggle');
  const navigation = $('#navigation');

  function closeMenu() {
    navigation.classList.remove('open');
    menuToggle.setAttribute('aria-expanded', 'false');
    menuToggle.setAttribute('aria-label', 'Открыть меню');
  }

  menuToggle.addEventListener('click', () => {
    const open = navigation.classList.toggle('open');
    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
  });
  $$('#navigation a').forEach((link) => link.addEventListener('click', closeMenu));
  document.addEventListener('click', (event) => {
    if (navigation.classList.contains('open') && !event.target.closest('.header')) closeMenu();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeMenu();
  });
  window.addEventListener('resize', () => {
    if (window.innerWidth > 800) closeMenu();
  });

  function goToTrial() {
    $('#form-result').hidden = true;
    closeMenu();
    $('#trial').scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'start' });
    window.setTimeout(() => $('#student-name').focus({ preventScroll: true }), prefersReducedMotion() ? 0 : 450);
  }

  $$('[data-enroll]').forEach((button) => {
    button.addEventListener('click', () => goToTrial());
  });

  /* Кнопка «Выбрать абонемент»: скрытые поля subscription/duration,
     строка выбора над формой и прокрутка к форме (план, шаг 9.5). */
  function chooseSubscription(lessons, duration) {
    const subscriptionField = $('#subscription');
    const durationField = $('#duration');
    if (subscriptionField) subscriptionField.value = String(lessons);
    if (durationField) durationField.value = String(duration);

    const choice = $('#subscription-choice');
    if (choice) {
      choice.textContent = `Вы выбрали абонемент: ${subscriptionWord(lessons)} по ${duration} минут. Оплата после бесплатного пробного урока.`;
      choice.hidden = false;
    }
    goToTrial();
  }

  $('.price-section')?.addEventListener('click', (event) => {
    const button = event.target.closest('[data-subscription]');
    if (!button) return;
    chooseSubscription(Number(button.dataset.subscription), Number(button.dataset.duration));
  });

  /* ------------------------------------------------------------------ *
   *  Тренеры: слайдер. Нативная прокрутка со snap-точками; стрелки и
   *  точки листают карточки. Без JavaScript трек остаётся обычным
   *  скролл-контейнером (тач/скролл работают).
   * ------------------------------------------------------------------ */
  const teamSlider = $('[data-team-slider]');
  if (teamSlider) {
    const track = teamSlider.querySelector('.team-track');
    const cards = track ? Array.from(track.children) : [];
    const prevButton = teamSlider.querySelector('[data-team-prev]');
    const nextButton = teamSlider.querySelector('[data-team-next]');
    const dotsWrap = teamSlider.querySelector('[data-team-dots]');

    if (cards.length < 2) {
      teamSlider.classList.add('is-static');
    } else {
      const gap = () => {
        const style = getComputedStyle(track);
        return parseFloat(style.columnGap || style.gap) || 0;
      };
      const step = () => cards[0].offsetWidth + gap();

      const dots = cards.map((card, index) => {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'team-dot';
        dot.setAttribute('aria-label', 'Показать карточку тренера ' + (index + 1));
        dot.addEventListener('click', () => {
          track.scrollTo({ left: index * step(), behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
        });
        dotsWrap.append(dot);
        return dot;
      });

      function syncSlider() {
        const index = step() ? Math.round(track.scrollLeft / step()) : 0;
        dots.forEach((dot, dotIndex) => {
          dot.classList.toggle('active', dotIndex === index);
        });
        prevButton.disabled = track.scrollLeft <= 2;
        nextButton.disabled = track.scrollLeft >= track.scrollWidth - track.clientWidth - 2;
      }

      prevButton.addEventListener('click', () => {
        track.scrollBy({ left: -step(), behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
      });
      nextButton.addEventListener('click', () => {
        track.scrollBy({ left: step(), behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
      });
      track.addEventListener('scroll', syncSlider, { passive: true });
      window.addEventListener('resize', syncSlider);
      syncSlider();
    }
  }

  /* UTM-метки и адрес страницы — в скрытые поля формы (план, шаги 11.2, 14). */
  try {
    const params = new URLSearchParams(window.location.search);
    ['source', 'medium', 'campaign'].forEach((key) => {
      const field = $(`#utm-${key}`);
      if (field) field.value = (params.get(`utm_${key}`) || '').slice(0, 200);
    });
  } catch { /* старый браузер без URLSearchParams — поля останутся пустыми */ }
  const pageUrlField = $('#page-url');
  if (pageUrlField) pageUrlField.value = window.location.href.slice(0, 500);

  const enrollmentForm = $('#enrollment-form');
  const formResult = $('#form-result');
  const submitButton = enrollmentForm.querySelector('button[type="submit"]');
  let formBusy = false;

  function showResult(success, text) {
    const title = document.createElement('strong');
    title.textContent = success ? 'Заявка отправлена' : 'Не удалось отправить';
    const message = document.createElement('p');
    message.textContent = text;
    formResult.replaceChildren(title, message);
    formResult.classList.toggle('is-error', !success);
    formResult.hidden = false;
    formResult.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'nearest' });
    formResult.focus({ preventScroll: true });
  }

  function setFieldError(input, message) {
    input.setCustomValidity(message);
    input.setAttribute('aria-invalid', 'true');
    let error = document.getElementById(`${input.id}-error`);
    if (!error) {
      error = document.createElement('p');
      error.className = 'field-error';
      error.id = `${input.id}-error`;
      input.insertAdjacentElement('afterend', error);
    }
    error.textContent = message;
    error.hidden = false;
    input.setAttribute('aria-describedby', error.id);
  }

  function clearFieldError(input) {
    input.setCustomValidity('');
    input.removeAttribute('aria-invalid');
    input.removeAttribute('aria-describedby');
    const error = document.getElementById(`${input.id}-error`);
    if (error) {
      error.textContent = '';
      error.hidden = true;
    }
  }

  function validateForm() {
    const nameInput = $('#student-name');
    const contactInput = $('#contact');
    const name = nameInput.value.trim();
    const contact = contactInput.value.trim();
    clearFieldError(nameInput);
    clearFieldError(contactInput);

    if (name.length < 2 || name.length > 80) {
      setFieldError(nameInput, 'Укажите имя — от 2 до 80 символов.');
      nameInput.reportValidity();
      nameInput.focus();
      return null;
    }

    const digits = contact.replace(/\D/g, '');
    const isTelegram = /^@[a-zA-Z0-9_]{5,32}$/.test(contact);
    const isPhone = /^[+\d\s()-]{7,25}$/.test(contact) && digits.length >= 7 && digits.length <= 15;
    if (!isTelegram && !isPhone) {
      setFieldError(contactInput, 'Укажите телефон с кодом страны или Telegram в формате @username.');
      contactInput.reportValidity();
      contactInput.focus();
      return null;
    }

    if (!enrollmentForm.checkValidity()) {
      enrollmentForm.reportValidity();
      return null;
    }
    return { name, contact };
  }

  enrollmentForm.addEventListener('submit', async (event) => {
    if (!window.fetch || !window.FormData) return;
    event.preventDefault();
    if (formBusy) return;

    const values = validateForm();
    if (!values) return;

    const data = new FormData(enrollmentForm);
    data.set('name', values.name);
    data.set('contact', values.contact);

    const originalLabel = submitButton.textContent;
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 30000);
    formBusy = true;
    submitButton.disabled = true;
    submitButton.textContent = 'Отправляем…';
    enrollmentForm.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(enrollmentForm.action, {
        method: 'POST',
        body: data,
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        signal: controller.signal
      });
      const result = await response.json().catch(() => ({}));

      if (response.ok && result.ok) {
        $('#student-name').value = '';
        $('#contact').value = '';
        showResult(true, result.message || 'Спасибо! Заявка принята. Мы свяжемся с вами в ближайшее время.');
      } else {
        const fieldErrors = result.errors && typeof result.errors === 'object' ? result.errors : {};
        let firstInvalid = null;
        Object.entries(fieldErrors).forEach(([field, message]) => {
          const input = field === 'name' ? $('#student-name') : field === 'contact' ? $('#contact') : null;
          if (input && typeof message === 'string') {
            setFieldError(input, message);
            firstInvalid ||= input;
          }
        });
        showResult(false, result.error || 'Не получилось отправить заявку. Проверьте поля или напишите нам.');
        firstInvalid?.focus();
      }
    } catch (error) {
      const message = error.name === 'AbortError'
        ? 'Сервер отвечает слишком долго. Проверьте соединение и попробуйте ещё раз.'
        : 'Не получилось отправить заявку. Проверьте интернет и повторите отправку.';
      showResult(false, message);
    } finally {
      window.clearTimeout(timeout);
      formBusy = false;
      submitButton.disabled = false;
      submitButton.textContent = originalLabel;
      enrollmentForm.removeAttribute('aria-busy');
    }
  });

  ['student-name', 'contact'].forEach((id) => {
    $(`#${id}`).addEventListener('input', (event) => {
      clearFieldError(event.target);
      formResult.hidden = true;
    });
  });
  $$('#enrollment-form select').forEach((select) => {
    select.addEventListener('change', () => { formResult.hidden = true; });
  });
})();