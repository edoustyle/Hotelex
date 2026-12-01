/* =====================================================================
   Hotelex - scripts de todas as páginas
   Cada bloco só roda se a página tiver o elemento correspondente.
   ===================================================================== */

// ---------------------------------------------------------------------
// Slider de fotos (login, cadastro, anuncie)
// ---------------------------------------------------------------------
document.querySelectorAll('[data-slider]').forEach((slider) => {
  const fotos = slider.querySelectorAll('.slider__foto');
  const pontos = slider.querySelectorAll('.slider__ponto');
  let atual = 0;

  const mostrar = (i) => {
    fotos[atual].classList.remove('ativo');
    pontos[atual].classList.remove('ativo');
    atual = (i + fotos.length) % fotos.length;
    fotos[atual].classList.add('ativo');
    pontos[atual].classList.add('ativo');
  };

  let timer = setInterval(() => mostrar(atual + 1), 4000);
  pontos.forEach((ponto, i) => ponto.addEventListener('click', () => {
    clearInterval(timer);
    mostrar(i);
    timer = setInterval(() => mostrar(atual + 1), 4000);
  }));
});

// ---------------------------------------------------------------------
// Mostrar / esconder senha
// ---------------------------------------------------------------------
document.querySelectorAll('[data-ver-senha]').forEach((botao) => {
  botao.addEventListener('click', () => {
    const campos = botao.dataset.verSenha.split(' ').map((id) => document.getElementById(id));
    const mostrar = campos[0].type === 'password';
    campos.forEach((c) => { c.type = mostrar ? 'text' : 'password'; });
    botao.querySelector('i').className = mostrar ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
    botao.setAttribute('aria-label', mostrar ? 'Esconder senha' : 'Mostrar senha');
  });
});

// ---------------------------------------------------------------------
// Máscaras de CPF, CNPJ e telefone
// ---------------------------------------------------------------------
const mascaras = {
  cpf: (v) => v.slice(0, 11)
    .replace(/(\d{3})(\d)/, '$1.$2')
    .replace(/(\d{3})(\d)/, '$1.$2')
    .replace(/(\d{3})(\d{1,2})$/, '$1-$2'),
  cnpj: (v) => v.slice(0, 14)
    .replace(/^(\d{2})(\d)/, '$1.$2')
    .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
    .replace(/\.(\d{3})(\d)/, '.$1/$2')
    .replace(/(\d{4})(\d)/, '$1-$2'),
  telefone: (v) => v.slice(0, 11)
    .replace(/^(\d{2})(\d)/, '($1) $2')
    .replace(/(\d)(\d{4})$/, '$1-$2'),
};

document.querySelectorAll('[data-mascara]').forEach((input) => {
  const aplicar = () => { input.value = mascaras[input.dataset.mascara](input.value.replace(/\D/g, '')); };
  input.addEventListener('input', aplicar);
  if (input.value) aplicar();
});

// ---------------------------------------------------------------------
// Validação dos formulários (verde = ok, vermelho = erro)
// O servidor valida de novo; isto aqui é só para ajudar quem preenche.
// ---------------------------------------------------------------------
function validarCampo(input) {
  const campo = input.closest('.campo');
  if (!campo) return true;

  if (input.dataset.igualA) {
    const outro = document.getElementById(input.dataset.igualA);
    input.setCustomValidity(input.value === outro.value ? '' : 'diferente');
  }

  const valido = input.checkValidity();
  const vazio = input.value === '';
  campo.classList.toggle('valido', valido && !vazio);
  campo.classList.toggle('invalido', !valido && (!vazio || campo.dataset.tocado));

  const msg = campo.querySelector('.campo__msg');
  if (msg) msg.textContent = campo.classList.contains('invalido') ? msg.dataset.msg : '';
  return valido;
}

document.querySelectorAll('form[data-validar]').forEach((form) => {
  const campos = form.querySelectorAll('.campo input, .campo select, .campo textarea');

  campos.forEach((input) => {
    input.addEventListener('input', () => {
      validarCampo(input);
      // a confirmação de senha depende da senha
      form.querySelectorAll(`[data-igual-a="${input.id}"]`).forEach((c) => c.value && validarCampo(c));
    });
    input.addEventListener('blur', () => {
      input.closest('.campo').dataset.tocado = '1';
      validarCampo(input);
    });
  });

  form.addEventListener('submit', (evento) => {
    let primeiroErro = null;
    campos.forEach((input) => {
      input.closest('.campo').dataset.tocado = '1';
      if (!validarCampo(input) && !primeiroErro) primeiroErro = input;
    });
    if (primeiroErro) {
      evento.preventDefault();
      primeiroErro.focus();
    }
  });
});

// ---------------------------------------------------------------------
// Lista de fotos escolhidas no upload (com botão de remover)
// ---------------------------------------------------------------------
document.querySelectorAll('[data-upload]').forEach((input) => {
  const lista = document.querySelector('[data-upload-lista]');

  const desenhar = () => {
    lista.innerHTML = '';
    [...input.files].forEach((arquivo, i) => {
      const item = document.createElement('li');
      item.innerHTML = '<span></span><button type="button" aria-label="Remover"><i class="fa-solid fa-circle-xmark"></i></button>';
      item.querySelector('span').textContent = arquivo.name;
      item.querySelector('button').addEventListener('click', () => {
        const restantes = new DataTransfer();
        [...input.files].forEach((f, j) => j !== i && restantes.items.add(f));
        input.files = restantes.files;
        desenhar();
      });
      lista.appendChild(item);
    });
  };

  input.addEventListener('change', desenhar);
});

// ---------------------------------------------------------------------
// Preço da reserva em tempo real (mesma regra de preco_diaria() no PHP)
// ---------------------------------------------------------------------
document.querySelectorAll('form[data-reserva]').forEach((form) => {
  const saida = form.querySelector('[data-preco-total]');
  const base = parseFloat(form.dataset.base);
  const [porCama, suite, casal, beliche, quartoExtra] = JSON.parse(form.dataset.regras);
  const real = (v) => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  const { checkin, checkout } = form.elements;

  const atualizar = () => {
    const camas = parseInt(form.elements.camas.value, 10);
    const tipoCama = form.elements.tipo_cama.value;
    const acomodacao = form.elements.acomodacao.value;
    const quartos = parseInt(form.elements.quartos.value, 10);

    // check-out nunca antes do check-in
    if (checkin.value) checkout.min = checkin.value;

    if (!camas || !tipoCama || !acomodacao) {
      saida.textContent = 'Preencha os dados para ver o preço';
      return;
    }

    let diaria = base + camas * porCama;
    if (acomodacao === 'Suíte') diaria += suite;
    if (tipoCama === 'Casal') diaria += casal;
    if (tipoCama === 'Beliche') diaria += beliche;
    diaria += Math.max(0, quartos - 1) * quartoExtra;

    const noites = (new Date(checkout.value) - new Date(checkin.value)) / 86400000;
    saida.innerHTML = noites > 0
      ? `<small>${real(diaria)} × ${noites} noite${noites > 1 ? 's' : ''}</small> Total: ${real(diaria * noites)}`
      : `Diária: ${real(diaria)} <small>escolha as datas para ver o total</small>`;
  };

  form.addEventListener('input', atualizar);
  form.addEventListener('change', atualizar);
  atualizar();
});

// ---------------------------------------------------------------------
// Galeria de fotos do hotel
// ---------------------------------------------------------------------
document.querySelectorAll('[data-galeria]').forEach((galeria) => {
  const principal = galeria.querySelector('[data-galeria-principal]');
  galeria.querySelectorAll('[data-galeria-foto]').forEach((botao) => {
    botao.addEventListener('click', () => { principal.src = botao.dataset.galeriaFoto; });
  });
});

// ---------------------------------------------------------------------
// Seletor de idioma do rodapé (troca só a bandeira)
// ---------------------------------------------------------------------
document.querySelectorAll('[data-idioma]').forEach((select) => {
  const bandeira = document.querySelector('[data-bandeira]');
  select.addEventListener('change', () => {
    bandeira.src = `https://img.icons8.com/color/48/${select.value}.png`;
  });
});
