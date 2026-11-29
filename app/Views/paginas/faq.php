<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
  <section class="pagina-header">
    <div class="container">
      <span class="eyebrow">Dúvidas</span>
      <h1>Perguntas de quem já é da casa.</h1>
      <p>Tudo o que você precisa saber antes de fazer ou agendar seu pedido.</p>
    </div>
  </section>

  <main class="secao">
    <div class="container">
      <div class="faq-lista" id="faqLista"></div>

      <div class="faq-cta rv">
        <div>
          <h2>Ainda tem dúvidas?</h2>
          <p>Fale direto com a nossa equipe pelo WhatsApp.</p>
        </div>
        <a href="https://api.whatsapp.com/send?phone=5542999823994&text=Ol%C3%A1!%20Gostaria%20de%20tirar%20uma%20d%C3%BAvida%20sobre%20as%20encomendas." target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp">
          <?= $this->include('layouts/icone_whatsapp') ?>
          Conversar no WhatsApp
        </a>
      </div>
    </div>
  </main>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
  <script <?= csp_script_nonce() ?>>
    const PERGUNTAS = [
      { p: 'Como faço um pedido?', r: 'Escolha os produtos no cardápio, adicione ao carrinho e siga para o agendamento. Você vai escolher a data, o horário e a forma de entrega antes de confirmar o pedido pelo WhatsApp.' },
      { p: 'Com quanto tempo de antecedência devo encomendar?', r: 'Recomendamos pelo menos 2 dias de antecedência para bolos e tortas personalizadas. Para pães e doces do dia a dia, aceitamos encomendas com 1 dia de antecedência.' },
      { p: 'Vocês fazem entrega?', r: 'Sim! Durante o agendamento você pode escolher entre retirar na loja ou receber no seu endereço em Ponta Grossa e região.' },
      { p: 'Quais formas de pagamento são aceitas?', r: 'Aceitamos Pix, cartão de débito/crédito e dinheiro. Você escolhe a forma de pagamento na finalização do pedido.' },
      { p: 'Posso cancelar ou alterar meu pedido?', r: 'Sim! Fale com a gente pelo WhatsApp o quanto antes, informando o número do pedido. Antes do início do preparo, o valor pago é devolvido integralmente. As regras completas estão nos Termos e Condições, no rodapé do site.' },
      { p: 'Tenho alergia ou restrição alimentar. Posso pedir?', r: 'Nossa cozinha manipula trigo (glúten), leite, ovos, soja, amendoim e castanhas, e os produtos podem conter traços desses ingredientes. Fale com a gente pelo WhatsApp antes de fazer o pedido para confirmarmos os ingredientes.' },
      { p: 'Como vejo, baixo ou apago meus dados?', r: 'Em Minha conta → Meus dados você edita suas informações, baixa uma cópia de tudo o que guardamos e pode excluir sua conta. Os detalhes estão na Política de Privacidade, no rodapé do site.' },
      { p: 'Vocês fazem produtos personalizados?', r: 'Fazemos! Bolos com mensagens, decorações temáticas e tamanhos sob medida podem ser combinados diretamente pelo WhatsApp.' },
      { p: 'Como acompanho o status do meu pedido?', r: 'Na aba "Meus Pedidos", dentro da sua conta, você acompanha em tempo real se seu pedido está aguardando, confirmado, em preparo ou pronto.' }
    ];

    const listaEl = document.getElementById('faqLista');
    if (listaEl) {
      listaEl.innerHTML = PERGUNTAS.map((item, i) => `
        <div class="faq-item" data-indice="${i}">
          <button class="faq-pergunta" aria-expanded="false">
            <span>${escapeHtml(item.p)}</span>
            <span class="material-symbols-outlined" aria-hidden="true">add</span>
          </button>
          <div class="faq-resposta"><div><p>${escapeHtml(item.r)}</p></div></div>
        </div>
      `).join('');

      listaEl.querySelectorAll('.faq-pergunta').forEach(btn => {
        btn.addEventListener('click', () => {
          const item = btn.closest('.faq-item');
          const aberto = item.classList.toggle('aberto');
          btn.setAttribute('aria-expanded', String(aberto));
        });
      });
    }
  </script>
<?= $this->endSection() ?>
