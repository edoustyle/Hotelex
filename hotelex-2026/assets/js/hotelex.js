/* =====================================================================
   Hotelex 2026 — interações
   Cada bloco só age se a página tiver o elemento correspondente.
   Textos traduzidos chegam do PHP em <script id="textos-js">.
   ===================================================================== */
const T = JSON.parse(document.getElementById('textos-js')?.textContent || '{}');
const $ = (sel, raiz = document) => raiz.querySelector(sel);
const $$ = (sel, raiz = document) => [...raiz.querySelectorAll(sel)];
const LOCAL = { pt: 'pt-BR', en: 'en-US', es: 'es-ES' }[document.documentElement.lang.slice(0, 2)] || 'pt-BR';
const dinheiro = (v) => {
  const n = v.toLocaleString(LOCAL, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  return LOCAL === 'en-US' ? `R$${n}` : `R$ ${n}`;
};

// ---------------------------------------------------------------------
// Tema claro / escuro
// ---------------------------------------------------------------------
$$('[data-alternar-tema]').forEach((botao) => botao.addEventListener('click', () => {
  const novo = document.documentElement.dataset.tema === 'escuro' ? 'claro' : 'escuro';
  document.documentElement.dataset.tema = novo;
  localStorage.setItem('tema', novo);
}));

// ---------------------------------------------------------------------
// Navegação: sombra ao rolar, menu móvel, menus suspensos
// ---------------------------------------------------------------------
const nav = $('[data-nav]');
if (nav) {
  // Como no Sirocco: a navegação fica "noite" quando passa por cima das seções escuras
  const escuras = $$('.noite, .anoitecer');
  const aoRolar = () => {
    nav.classList.toggle('rolou', scrollY > 30);
    const sobre = escuras.some((s) => { const r = s.getBoundingClientRect(); return r.top < 60 && r.bottom > 40; });
    nav.classList.toggle('sobre-noite', sobre);
  };
  addEventListener('scroll', aoRolar, { passive: true });
  aoRolar();

  const botaoMenu = $('[data-abrir-menu]');
  const menuMovel = $('#menu-movel');
  botaoMenu?.addEventListener('click', () => {
    const aberto = botaoMenu.getAttribute('aria-expanded') === 'true';
    botaoMenu.setAttribute('aria-expanded', String(!aberto));
    menuMovel.hidden = aberto;
  });
}

// fecha menus <details> ao clicar fora ou apertar Esc
document.addEventListener('click', (ev) => {
  $$('[data-menu][open]').forEach((m) => { if (!m.contains(ev.target)) m.open = false; });
});
document.addEventListener('keydown', (ev) => {
  if (ev.key === 'Escape') $$('[data-menu][open]').forEach((m) => { m.open = false; m.querySelector('summary').focus(); });
});

// ---------------------------------------------------------------------
// Mensagens (toast): somem sozinhas
// ---------------------------------------------------------------------
$$('[data-toast]').forEach((toast, i) => {
  const fechar = () => { toast.classList.add('saindo'); setTimeout(() => toast.remove(), 400); };
  $('[data-fechar-toast]', toast)?.addEventListener('click', fechar);
  setTimeout(fechar, 6000 + i * 800);
});

// ---------------------------------------------------------------------
// Animações de entrada ao rolar + contadores
// ---------------------------------------------------------------------
const revelaveis = $$('.revelar, .revelar-grupo');
if ('IntersectionObserver' in window) {
  const obs = new IntersectionObserver((itens) => itens.forEach((item) => {
    if (item.isIntersecting) { item.target.classList.add('visivel'); obs.unobserve(item.target); }
  }), { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
  revelaveis.forEach((el) => obs.observe(el));

  const obsNum = new IntersectionObserver((itens) => itens.forEach((item) => {
    if (!item.isIntersecting) return;
    const el = item.target; const alvo = +el.dataset.contar; const inicio = performance.now();
    const passo = (agora) => {
      const t = Math.min(1, (agora - inicio) / 1400);
      el.textContent = Math.round(alvo * (1 - Math.pow(1 - t, 3)));
      if (t < 1) requestAnimationFrame(passo);
    };
    requestAnimationFrame(passo);
    obsNum.unobserve(el);
  }), { threshold: 0.6 });
  $$('[data-contar]').forEach((el) => obsNum.observe(el));
} else {
  revelaveis.forEach((el) => el.classList.add('visivel'));
}

// Parallax suave na foto do topo
const parallax = $('[data-parallax]');
if (parallax && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
  addEventListener('scroll', () => {
    if (scrollY < innerHeight) parallax.style.transform = `translateY(${scrollY * 0.25}px)`;
  }, { passive: true });
}

// Estrelas da transição dia → noite
$$('[data-estrelas]').forEach((ceu) => {
  for (let i = 0; i < 70; i++) {
    const s = document.createElement('span');
    const tam = Math.random() * 2 + 1;
    s.className = 'estrela';
    s.style.cssText = `width:${tam}px;height:${tam}px;left:${Math.random() * 100}%;top:${30 + Math.random() * 70}%;--dur:${2 + Math.random() * 3}s;--atraso:${Math.random() * 4}s`;
    ceu.appendChild(s);
  }
});

// ---------------------------------------------------------------------
// Datas: check-out sempre depois do check-in
// ---------------------------------------------------------------------
$$('[data-checkin]').forEach((entrada) => {
  const form = entrada.form;
  const saida = $('[data-checkout]', form);
  if (!saida) return;
  const ajustar = () => {
    if (!entrada.value) return;
    const minimo = new Date(entrada.value + 'T12:00');
    minimo.setDate(minimo.getDate() + 1);
    const iso = minimo.toISOString().slice(0, 10);
    saida.min = iso;
    if (!saida.value || saida.value < iso) saida.value = iso;
  };
  entrada.addEventListener('change', () => { ajustar(); saida.dispatchEvent(new Event('change', { bubbles: true })); });
  ajustar();
});

// ---------------------------------------------------------------------
// Favoritos sem recarregar a página
// ---------------------------------------------------------------------
$$('[data-favorito]').forEach((form) => form.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const botao = $('button', form);
  try {
    const resp = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
    if (resp.status === 401) { location.href = (await resp.json()).login; return; }
    const { favorito } = await resp.json();
    // atualiza todos os corações do mesmo hotel na página
    const id = form.elements.hotel.value;
    $$(`[data-favorito] input[name="hotel"][value="${id}"]`).forEach((inp) => {
      const b = $('button', inp.form);
      b.classList.toggle('ativo', favorito);
      b.setAttribute('aria-pressed', String(favorito));
      b.setAttribute('aria-label', favorito ? b.dataset.rotuloOn : b.dataset.rotuloOff);
    });
    if (!favorito && form.closest('[data-remover-ao-desfavoritar]')) form.closest('.card').remove();
  } catch { form.submit(); }
  botao.blur();
}));

// ---------------------------------------------------------------------
// Senha: mostrar/esconder e medidor de força
// ---------------------------------------------------------------------
$$('[data-ver-senha]').forEach((botao) => botao.addEventListener('click', () => {
  const campo = document.getElementById(botao.dataset.verSenha);
  const mostrar = campo.type === 'password';
  campo.type = mostrar ? 'text' : 'password';
  $('use', botao).setAttribute('href', $('use', botao).getAttribute('href').replace(/#.*/, mostrar ? '#eye-off' : '#eye'));
  botao.setAttribute('aria-label', mostrar ? T.esconderSenha : T.mostrarSenha);
}));

$$('[data-forca]').forEach((medidor) => {
  const campo = document.getElementById(medidor.dataset.forca);
  const texto = medidor.nextElementSibling;
  campo.addEventListener('input', () => {
    const s = campo.value;
    let nivel = 0;
    if (s.length >= 8) nivel++;
    if (/[a-z]/i.test(s) && /\d/.test(s)) nivel++;
    if (/[A-Z]/.test(s) && /[a-z]/.test(s)) nivel++;
    if (/[^A-Za-z0-9]/.test(s) || s.length >= 12) nivel++;
    if (!s) nivel = 0;
    medidor.dataset.nivel = nivel;
    if (texto) texto.textContent = s ? T.forca[nivel] : T.forcaDica;
  });
});

// confirmação de senha
$$('[data-igual-a]').forEach((campo) => {
  const outro = document.getElementById(campo.dataset.igualA);
  const checar = () => campo.setCustomValidity(campo.value && campo.value !== outro.value ? T.senhasDiferentes : '');
  campo.addEventListener('input', checar);
  outro.addEventListener('input', checar);
});

// ---------------------------------------------------------------------
// Máscaras: CPF, CNPJ, telefone, cartão
// ---------------------------------------------------------------------
const mascaras = {
  cpf: (v) => v.slice(0, 11).replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2'),
  cnpj: (v) => v.slice(0, 14).replace(/^(\d{2})(\d)/, '$1.$2').replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3').replace(/\.(\d{3})(\d)/, '.$1/$2').replace(/(\d{4})(\d)/, '$1-$2'),
  telefone: (v) => v.slice(0, 11).replace(/^(\d{2})(\d)/, '($1) $2').replace(/(\d)(\d{4})$/, '$1-$2'),
  cartao: (v) => v.slice(0, 16).replace(/(\d{4})(?=\d)/g, '$1 '),
  validade: (v) => v.slice(0, 4).replace(/(\d{2})(\d)/, '$1/$2'),
};
$$('[data-mascara]').forEach((campo) => {
  const aplicar = () => { campo.value = mascaras[campo.dataset.mascara](campo.value.replace(/\D/g, '')); };
  campo.addEventListener('input', aplicar);
  if (campo.value) aplicar();
});

// ---------------------------------------------------------------------
// Validação: marca o campo em vermelho/verde depois que o usuário sai dele
// ---------------------------------------------------------------------
$$('form[data-validar]').forEach((form) => {
  form.noValidate = true;
  const campos = $$('input, select, textarea', form).filter((c) => c.willValidate && c.type !== 'hidden');
  const marcar = (c) => {
    const caixa = c.closest('.campo');
    if (!caixa) return c.checkValidity();
    const ok = c.checkValidity();
    caixa.classList.toggle('invalido', !ok);
    caixa.classList.toggle('valido', ok && c.value !== '');
    let msg = $('.campo__erro', caixa);
    if (!ok) {
      if (!msg) { msg = document.createElement('small'); msg.className = 'campo__erro'; caixa.appendChild(msg); }
      msg.textContent = c.validity.valueMissing ? T.obrigatorio : (c.validationMessage || T.invalido);
      c.setAttribute('aria-invalid', 'true');
    } else {
      msg?.remove();
      c.removeAttribute('aria-invalid');
    }
    return ok;
  };
  campos.forEach((c) => {
    c.addEventListener('blur', () => { if (c.value) marcar(c); });
    c.addEventListener('input', () => { if (c.closest('.campo')?.classList.contains('invalido')) marcar(c); });
  });
  form.addEventListener('submit', (ev) => {
    const invalidos = campos.filter((c) => !marcar(c));
    if (invalidos.length) { ev.preventDefault(); invalidos[0].focus(); }
  });
});

// ---------------------------------------------------------------------
// Reserva: escolher quarto e calcular o preço
// ---------------------------------------------------------------------
$$('form[data-reserva]').forEach((form) => {
  const quartos = JSON.parse(form.dataset.quartos);
  const { checkin, checkout, quarto, qtd, hospedes } = form.elements;
  const resumo = $('[data-resumo]', form);
  const botao = $('[type="submit"]', form);

  const atualizar = () => {
    const q = quartos[quarto.value];
    $$('[data-escolher-quarto]').forEach((b) => b.closest('.quarto').classList.toggle('selecionado', b.dataset.escolherQuarto === quarto.value));
    const noites = checkin.value && checkout.value ? Math.round((new Date(checkout.value) - new Date(checkin.value)) / 864e5) : 0;
    if (!q || noites <= 0) {
      resumo.innerHTML = `<p class="resumo__nota">${T.escolhaDatas}</p>`;
      return;
    }
    // quantidade mínima de quartos para caber todos os hóspedes
    const minimo = Math.ceil((+hospedes.value || 1) / q.capacidade);
    if (+qtd.value < minimo) qtd.value = minimo;
    const subtotal = q.preco * noites * +qtd.value;
    resumo.innerHTML = `
      <div><span>${dinheiro(q.preco)} × ${noites} ${noites > 1 ? T.noites : T.noite}${+qtd.value > 1 ? ` × ${qtd.value} ${T.quartos}` : ''}</span><span>${dinheiro(subtotal)}</span></div>
      <div><span>${T.taxas}</span><span>${T.incluso}</span></div>
      <div class="resumo__total"><span>${T.total}</span><span>${dinheiro(subtotal)}</span></div>`;
  };

  $$('[data-escolher-quarto]').forEach((b) => b.addEventListener('click', () => {
    quarto.value = b.dataset.escolherQuarto;
    atualizar();
    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }));
  form.addEventListener('input', atualizar);
  form.addEventListener('change', atualizar);
  atualizar();
  botao?.removeAttribute('disabled');
});

// Checkout: mostra campos do método de pagamento escolhido
$$('[data-metodos]').forEach((caixa) => {
  const form = caixa.closest('form');
  const aplicar = () => {
    const escolhido = $('input[name="pagamento"]:checked', caixa)?.value || '';
    form.dataset.pagamento = escolhido;
    $$('.cartao-campos input', form).forEach((c) => { c.required = escolhido === 'cartao'; c.disabled = escolhido !== 'cartao'; });
  };
  caixa.addEventListener('change', aplicar);
  aplicar();
});

// ---------------------------------------------------------------------
// Confirmação antes de ações importantes (cancelar reserva, excluir...)
// ---------------------------------------------------------------------
$$('form[data-confirmar]').forEach((form) => form.addEventListener('submit', (ev) => {
  if (form.dataset.confirmado) return;
  ev.preventDefault();
  const dialogo = document.createElement('dialog');
  dialogo.className = 'dialogo';
  dialogo.innerHTML = `<h2></h2><p></p><div class="form__acoes"><button type="button" class="botao botao--perigo" data-sim></button><button type="button" class="botao botao--contorno" data-nao></button></div>`;
  $('h2', dialogo).textContent = form.dataset.confirmar;
  $('p', dialogo).textContent = form.dataset.confirmarTexto || '';
  $('[data-sim]', dialogo).textContent = form.dataset.confirmarSim || T.confirmar;
  $('[data-nao]', dialogo).textContent = T.voltar;
  document.body.appendChild(dialogo);
  dialogo.showModal();
  $('[data-nao]', dialogo).onclick = () => { dialogo.close(); dialogo.remove(); };
  $('[data-sim]', dialogo).onclick = () => { form.dataset.confirmado = '1'; form.requestSubmit(); };
}));

// ---------------------------------------------------------------------
// Galeria do hotel (abre a foto em tela cheia)
// ---------------------------------------------------------------------
$$('[data-galeria]').forEach((galeria) => {
  const fotos = $$('[data-foto]', galeria).map((b) => b.dataset.foto);
  let atual = 0;
  const dialogo = document.createElement('dialog');
  dialogo.className = 'dialogo';
  dialogo.style.cssText = 'max-width:min(1100px,95vw);padding:12px;background:#000';
  dialogo.innerHTML = `<img alt="" style="width:100%;max-height:80vh;object-fit:contain;border-radius:16px">
    <div style="display:flex;justify-content:space-between;padding:10px 4px 0;color:#fff">
      <button class="botao-icone" style="color:#fff" data-ant aria-label="${T.anterior}">←</button>
      <span data-pos></span>
      <button class="botao-icone" style="color:#fff" data-prox aria-label="${T.proxima}">→</button>
      <button class="botao-icone" style="color:#fff" data-fechar aria-label="${T.fechar}">✕</button></div>`;
  document.body.appendChild(dialogo);
  const mostrar = (i) => {
    atual = (i + fotos.length) % fotos.length;
    $('img', dialogo).src = fotos[atual];
    $('[data-pos]', dialogo).textContent = `${atual + 1} / ${fotos.length}`;
  };
  $$('[data-foto]', galeria).forEach((b, i) => b.addEventListener('click', () => { mostrar(i); dialogo.showModal(); }));
  $('[data-ant]', dialogo).onclick = () => mostrar(atual - 1);
  $('[data-prox]', dialogo).onclick = () => mostrar(atual + 1);
  $('[data-fechar]', dialogo).onclick = () => dialogo.close();
  dialogo.addEventListener('keydown', (ev) => {
    if (ev.key === 'ArrowLeft') mostrar(atual - 1);
    if (ev.key === 'ArrowRight') mostrar(atual + 1);
  });
  dialogo.addEventListener('click', (ev) => { if (ev.target === dialogo) dialogo.close(); });
});

// ---------------------------------------------------------------------
// Filtros da busca: valor do preço máximo + ordenar envia na hora
// ---------------------------------------------------------------------
$$('[data-faixa]').forEach((faixa) => {
  const saida = faixa.parentElement.querySelector('output');
  const mostrar = () => { saida.textContent = T.ate.replace('{valor}', dinheiro(+faixa.value)); };
  faixa.addEventListener('input', mostrar);
  mostrar();
});
$$('[data-enviar-ao-mudar]').forEach((campo) => campo.addEventListener('change', () => campo.form.submit()));

// Abas de idioma da descrição (painel do anunciante)
$$('[data-abas-idioma]').forEach((grupo) => {
  const botoes = $$('[role="tab"]', grupo);
  botoes.forEach((b) => b.addEventListener('click', () => {
    botoes.forEach((x) => {
      x.setAttribute('aria-selected', String(x === b));
      document.getElementById(x.getAttribute('aria-controls')).hidden = x !== b;
    });
  }));
});

// Pré-visualização das fotos escolhidas para upload
$$('[data-previa]').forEach((input) => {
  const alvo = document.getElementById(input.dataset.previa);
  input.addEventListener('change', () => {
    alvo.innerHTML = '';
    [...input.files].forEach((f) => {
      const fig = document.createElement('figure');
      const img = document.createElement('img');
      img.src = URL.createObjectURL(f);
      img.alt = f.name;
      fig.appendChild(img);
      alvo.appendChild(fig);
    });
  });
});
