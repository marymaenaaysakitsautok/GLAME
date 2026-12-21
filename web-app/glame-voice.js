/* GLAME global page voice-over and English-to-Tagalog speech support. */
(function () {
  'use strict';
  if (window.__glameVoiceInstalled) return;
  window.__glameVoiceInstalled = true;

  const style = document.createElement('style');
  style.textContent = `
    #glameVoicePanel{position:fixed;right:18px;bottom:18px;z-index:99999;width:min(350px,calc(100vw - 28px));font:500 14px/1.4 system-ui,-apple-system,Segoe UI,sans-serif;color:#243247;background:#fff;border:1px solid rgba(32,65,102,.18);border-radius:16px;box-shadow:0 10px 34px rgba(15,35,60,.22);overflow:hidden}
    #glameVoicePanel *{box-sizing:border-box}
    #glameVoicePanel .gv-head{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:11px 13px;background:#173b63;color:#fff;font-weight:750}
    #glameVoicePanel .gv-head small{font-size:11px;font-weight:500;opacity:.85}
    #glameVoicePanel .gv-body{padding:12px;display:grid;gap:9px}
    #glameVoicePanel .gv-row{display:flex;gap:7px;align-items:center}
    #glameVoicePanel .gv-field{display:grid;gap:4px}
    #glameVoicePanel .gv-field label{font-size:12px;font-weight:700;color:#40536a}
    #glameVoicePanel .gv-language{display:flex;gap:8px}
    #glameVoicePanel .gv-language button{flex:1;border:1px solid #ccd6e2;background:#f5f7fa}
    #glameVoicePanel .gv-language button[aria-pressed="true"]{background:#173b63;color:#fff;border-color:#173b63}
    #glameVoicePanel .gv-help{font-size:11px;color:#63748a}
    #glameVoicePanel button{border:0;border-radius:9px;padding:9px 11px;background:#e9f0f8;color:#173b63;font:700 13px system-ui,-apple-system,Segoe UI,sans-serif;cursor:pointer}
    #glameVoicePanel button.gv-primary{background:#e7a83e;color:#182b42;flex:1}
    #glameVoicePanel button:disabled{opacity:.45;cursor:not-allowed}
    #glameVoicePanel .gv-status{font-size:12px;color:#52647a;min-height:17px}
    #glameVoicePanel .gv-readalong{max-height:118px;overflow:auto;padding:9px 10px;border:1px solid #d7e1ec;border-radius:10px;background:#f7f9fc;color:#42536a;font-size:14px;line-height:1.75;scroll-behavior:smooth}
    #glameVoicePanel .gv-readalong .gv-word{border-radius:4px;padding:1px 0}
    #glameVoicePanel .gv-readalong .gv-word.is-speaking{background:#ffe08a;color:#172b43;box-shadow:0 0 0 2px #ffe08a;font-weight:800}
    #glameVoicePanel .gv-close{background:transparent;color:#fff;padding:2px 5px;font-size:18px}
    #glameVoiceToggle{position:fixed;right:18px;bottom:18px;z-index:99998;border:0;border-radius:999px;padding:12px 16px;background:#173b63;color:#fff;font:700 14px system-ui,sans-serif;box-shadow:0 8px 24px rgba(15,35,60,.25);cursor:pointer}
    @media(max-width:600px){#glameVoicePanel{right:10px;bottom:10px;width:calc(100vw - 20px)}#glameVoiceToggle{right:12px;bottom:12px}}
  `;
  document.head.appendChild(style);

  const panel = document.createElement('section');
  panel.id = 'glameVoicePanel';
  panel.setAttribute('aria-label', 'GLAME voice and translation controls');
  panel.hidden = true;
  panel.innerHTML = `
    <div class="gv-head"><span>🔊 Read Aloud <small>Listen and read along</small></span><button class="gv-close" type="button" aria-label="Close voice controls">×</button></div>
    <div class="gv-body">
      <div class="gv-field"><label>Choose language</label><div class="gv-language"><button type="button" id="glameVoiceEnglish" aria-pressed="true">English</button><button type="button" id="glameVoiceTagalog" aria-pressed="false">Tagalog</button></div></div>
      <div class="gv-help">Tap Read Aloud to hear this page. Select a part of the text first if you only want that part read.</div>
      <div class="gv-row"><button class="gv-primary" id="glameVoicePlay" type="button">▶ Read Aloud</button></div>
      <div class="gv-row"><button id="glameVoicePause" type="button" disabled>Ⅱ Pause</button><button id="glameVoiceResume" type="button" disabled>▶ Resume</button><button id="glameVoiceStop" type="button" disabled>■ Stop</button></div>
      <div class="gv-readalong" id="glameVoiceReadAlong" aria-live="off">The words being spoken will be highlighted here.</div>
      <div class="gv-status" id="glameVoiceStatus" role="status" aria-live="polite">Press Read Aloud to start.</div>
      <div class="gv-status">Tagalog needs internet. A Filipino voice must be available on your phone.</div>
    </div>`;
  document.body.appendChild(panel);

  const toggle = document.createElement('button');
  toggle.id = 'glameVoiceToggle';
  toggle.type = 'button';
  toggle.textContent = '🔊 Read Aloud';
  toggle.setAttribute('aria-expanded', 'false');
  document.body.appendChild(toggle);

  const $ = (id) => document.getElementById(id);
  const status = $('glameVoiceStatus');
  const readAlong = $('glameVoiceReadAlong');
  const play = $('glameVoicePlay');
  const pause = $('glameVoicePause');
  const resume = $('glameVoiceResume');
  const stop = $('glameVoiceStop');
  let selectedLanguage = 'en';
  const englishButton = $('glameVoiceEnglish');
  const tagalogButton = $('glameVoiceTagalog');
  let isPaused = false;
  let currentText = '';
  let active = false;
  let lastContentSection = null;
  let readAlongWords = [];
  let browserChunkOffset = 0;

  document.addEventListener('pointerdown', (event) => {
    const hit = event.target && event.target.closest && event.target.closest('article,section,.lesson-card,.activity-card,.game-card,.content-card,.card,[data-step],.question-card');
    if (hit && !hit.contains(panel) && !panel.contains(hit)) lastContentSection = hit;
  }, true);

  function setStatus(message) { status.textContent = message; }
  function setControls(running, paused) {
    active = running;
    isPaused = paused;
    pause.disabled = !running || paused;
    resume.disabled = !running || !paused;
    stop.disabled = !running;
    play.disabled = running;
  }

  function visibleTextFrom(root, excludeTagalog) {
    if (!root) return '';
    const skip = 'script,style,noscript,svg,canvas,iframe,button,input,select,textarea,option,nav,header,footer,aside,[aria-hidden="true"],#glameVoicePanel,#glameVoiceToggle,.sidebar,.mobile-sidebar,.sidebar-menu,.topbar,.navbar,.navigation,.mobile-menu,.menu-overlay';
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode(node) {
        const value = (node.nodeValue || '').replace(/\s+/g, ' ').trim();
        if (!value || value.length < 2) return NodeFilter.FILTER_REJECT;
        let el = node.parentElement;
        while (el && el !== root.parentElement) {
          if (el.matches && el.matches(skip)) return NodeFilter.FILTER_REJECT;
          if (excludeTagalog && el.matches && el.matches('.panuto,[class*=\"method_tl\" i],[data-lang=\"tl\" i],[lang^=\"tl\" i],.tagalog-instruction')) return NodeFilter.FILTER_REJECT;
          if (el.hidden || el.getAttribute('aria-hidden') === 'true') return NodeFilter.FILTER_REJECT;
          if (window.getComputedStyle) { const css = window.getComputedStyle(el); if (css.display === 'none' || css.visibility === 'hidden') return NodeFilter.FILTER_REJECT; }
          el = el.parentElement;
        }
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    const parts = [];
    while (walker.nextNode()) parts.push(walker.currentNode.nodeValue.replace(/\s+/g, ' ').trim());
    return parts.join(' ').replace(/\s+/g, ' ').trim();
  }

  function collectTargetText() {
    const selection = window.getSelection ? String(window.getSelection()).trim() : '';
    if (selection) return {text: selection, approvedTagalog: false, selected: true};
    const main = document.querySelector('main') || document.querySelector('[role="main"]') || document.body;
    return {text: visibleTextFrom(main, selectedLanguage === 'tl'), approvedTagalog: false, selected: false};
  }

  function chunkText(text, maxLength) {
    const sentences = text.match(/[^.!?]+[.!?]?/g) || [text];
    const chunks = [];
    let current = '';
    sentences.forEach(sentence => {
      sentence = sentence.trim();
      if (!sentence) return;
      while (sentence.length > maxLength) {
        const cut = sentence.lastIndexOf(' ', maxLength);
        const index = cut > 80 ? cut : maxLength;
        const piece = sentence.slice(0, index).trim();
        if (piece) chunks.push(piece);
        sentence = sentence.slice(index).trim();
      }
      if ((current + ' ' + sentence).trim().length > maxLength && current) {
        chunks.push(current.trim()); current = sentence;
      } else current += ' ' + sentence;
    });
    if (current.trim()) chunks.push(current.trim());
    return chunks;
  }

  async function translateChunk(text) {
    const cacheKey = 'glame-tl-v2-' + text;
    try {
      const cached = localStorage.getItem(cacheKey);
      if (cached) return cached;
    } catch (_) {}
    const response = await fetch('glame-voice-translate.php', {
      method: 'POST', credentials: 'same-origin',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({text})
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.translatedText) throw new Error(data.error || 'Translation service is temporarily unavailable.');
    try { localStorage.setItem(cacheKey, data.translatedText); } catch (_) {}
    return data.translatedText;
  }

  function nativeSpeechAvailable() {
    return !!(window.GlameAndroid && typeof window.GlameAndroid.speak === 'function');
  }

  function prepareReadAlong(text) {
    const words = [];
    const pieces = text.match(/\S+\s*/g) || [];
    let offset = 0;
    readAlong.innerHTML = '';
    pieces.forEach(piece => {
      const match = piece.match(/^(\S+)(\s*)$/);
      const word = match ? match[1] : piece;
      const trailing = match ? match[2] : '';
      const span = document.createElement('span');
      span.className = 'gv-word';
      span.textContent = word;
      readAlong.appendChild(span);
      words.push({start: offset, end: offset + word.length, element: span});
      if (trailing) readAlong.appendChild(document.createTextNode(trailing));
      offset += piece.length;
    });
    readAlongWords = words;
  }

  function highlightSpokenRange(start, end) {
    if (!readAlongWords.length) return;
    let activeWord = null;
    readAlongWords.forEach(item => {
      const activeNow = item.start < end && item.end > start;
      item.element.classList.toggle('is-speaking', activeNow);
      if (activeNow) activeWord = item.element;
    });
    if (activeWord) {
      const box = readAlong.getBoundingClientRect();
      const wordBox = activeWord.getBoundingClientRect();
      if (wordBox.top < box.top || wordBox.bottom > box.bottom) activeWord.scrollIntoView({block:'nearest',behavior:'smooth'});
    }
  }

  function speakText(text, lang) {
    prepareReadAlong(text);
    browserChunkOffset = 0;
    if (nativeSpeechAvailable()) {
      if (typeof window.GlameAndroid.setSpeechRate === 'function') window.GlameAndroid.setSpeechRate(0.90);
      window.GlameAndroid.speak(text, lang);
      setControls(true, false);
      setStatus(lang === 'tl' ? 'Reading the Tagalog version…' : 'Reading in English…');
      return;
    }
    if (!('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) {
      setStatus('Read aloud is not supported by this browser. Please use the GLAME Android app or an updated browser.');
      setControls(false, false); return;
    }
    window.speechSynthesis.cancel();
    const chunks = chunkText(text, 220);
    let index = 0;
    const speakNext = () => {
      if (isPaused || !active) return;
      if (index >= chunks.length) { setControls(false, false); setStatus('Finished reading this page.'); return; }
      const chunk = chunks[index++];
      const thisChunkOffset = browserChunkOffset;
      browserChunkOffset += chunk.length + 1;
      const utterance = new SpeechSynthesisUtterance(chunk);
      utterance.lang = lang === 'tl' ? 'fil-PH' : 'en-US';
      utterance.rate = 0.90;
      utterance.pitch = 1.0;
      utterance.onboundary = (event) => { if (typeof event.charIndex === 'number') { const start = thisChunkOffset + event.charIndex; const end = thisChunkOffset + (typeof event.charLength === 'number' && event.charLength > 0 ? event.charIndex + event.charLength : event.charIndex + 1); highlightSpokenRange(start, end); } };
      utterance.onend = speakNext;
      utterance.onerror = () => { setControls(false, false); setStatus('The selected voice is not available on this device.'); };
      window.speechSynthesis.speak(utterance);
    };
    setControls(true, false);
    setStatus(lang === 'tl' ? 'Reading the Tagalog version…' : 'Reading in English…');
    speakNext();
  }

  play.addEventListener('click', async () => {
    if (active) return;
    const content = collectTargetText();
    currentText = content.text;
    if (!currentText) { setStatus('There is no text to read on this screen.'); return; }
    play.disabled = true;
    try {
      if (selectedLanguage === 'tl' && !content.approvedTagalog) {
        setStatus('Preparing a simple Tagalog version. Please wait…');
        const chunks = chunkText(currentText, 420);
        const translated = [];
        for (let i = 0; i < chunks.length; i++) {
          translated.push(await translateChunk(chunks[i]));
          setStatus('Preparing Tagalog… ' + Math.round(((i + 1) / chunks.length) * 100) + '%');
        }
        speakText(translated.join(' '), 'tl');
      } else speakText(currentText, selectedLanguage);
    } catch (error) {
      setControls(false, false);
      setStatus(error.message || 'Could not translate this page. Please try again later.');
    } finally {
      if (!active) play.disabled = false;
    }
  });

  pause.addEventListener('click', () => {
    if (!active || isPaused) return;
    if (nativeSpeechAvailable()) window.GlameAndroid.pause();
    else if (window.speechSynthesis) window.speechSynthesis.pause();
    setControls(true, true); setStatus('Voice paused.');
  });
  resume.addEventListener('click', () => {
    if (!active || !isPaused) return;
    if (nativeSpeechAvailable()) window.GlameAndroid.resume();
    else if (window.speechSynthesis) window.speechSynthesis.resume();
    setControls(true, false); setStatus('Continuing…');
  });
  stop.addEventListener('click', () => {
    if (nativeSpeechAvailable()) window.GlameAndroid.stop();
    if (window.speechSynthesis) window.speechSynthesis.cancel();
    setControls(false, false); setStatus('Reading stopped.');
  });
  function chooseLanguage(lang) {
    selectedLanguage = lang;
    englishButton.setAttribute('aria-pressed', String(lang === 'en'));
    tagalogButton.setAttribute('aria-pressed', String(lang === 'tl'));
  }
  englishButton.addEventListener('click', () => chooseLanguage('en'));
  tagalogButton.addEventListener('click', () => chooseLanguage('tl'));
  toggle.addEventListener('click', () => {
    panel.hidden = !panel.hidden;
    toggle.setAttribute('aria-expanded', String(!panel.hidden));
    toggle.textContent = panel.hidden ? '🔊 Read Aloud' : '🔊 Hide Read Aloud';
  });
  panel.querySelector('.gv-close').addEventListener('click', () => {
    panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); toggle.textContent = '🔊 Read Aloud';
  });

  window.GlameNativeSpeech = window.GlameNativeSpeech || {};
  function chainNativeCallback(name, handler) {
    const previous = window.GlameNativeSpeech[name];
    window.GlameNativeSpeech[name] = function () {
      if (typeof previous === 'function') { try { previous.apply(this, arguments); } catch (_) {} }
      handler.apply(this, arguments);
    };
  }
  chainNativeCallback('_onWord', function (start, end) { highlightSpokenRange(Number(start) || 0, Number(end) || 0); });
  chainNativeCallback('_onDone', function () { readAlongWords.forEach(item => item.element.classList.remove('is-speaking')); setControls(false, false); setStatus('Finished reading this page.'); });
  chainNativeCallback('_onStopped', function () { readAlongWords.forEach(item => item.element.classList.remove('is-speaking')); setControls(false, false); setStatus('Reading stopped.'); });
  chainNativeCallback('_onPaused', function () { setControls(true, true); setStatus('Voice paused.'); });
  chainNativeCallback('_onError', function () { setControls(false, false); setStatus('The selected voice could not read this text. Check your phone voice settings.'); });
  chainNativeCallback('_onLanguageUnavailable', function () {
    setControls(false, false);
    setStatus('A Filipino/Tagalog voice is not installed on this phone. Install Filipino voice data in Android Text-to-Speech settings, then try again.');
  });
})();
