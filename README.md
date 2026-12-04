# Alice Lara — cartão de visitas + lojinha

Página única com a marca, as redes, o catálogo de produtos com compra via PIX e o contato pelo WhatsApp.
PHP puro (8.0+), sem banco de dados e sem dependências externas — roda direto no XAMPP.

## Rodar no XAMPP

1. A pasta já está em `C:\xampp\htdocs\Alice`.
2. Inicie o **Apache** no painel do XAMPP.
3. Abra **http://localhost/Alice/**

Enquanto estiver no localhost, uma faixa amarela no topo lista o que falta configurar.

## Painel da Alice (/admin)

Abra **http://localhost/Alice/admin/** (no site publicado: `seudominio.com.br/admin/`).

- **Primeiro acesso:** na primeira vez, a página pede para criar usuário e senha (mínimo 8 caracteres).
  Por segurança, isso só é liberado no próprio computador (localhost). Para criar o acesso direto na
  hospedagem, defina um código em `config/config.local.php`:
  `'admin' => ['codigo_primeiro_acesso' => 'um-codigo-dificil']`, e ele será pedido no formulário.
- **No painel dá para:** cadastrar produto (foto, nome, descrição, preço), editar, trocar a foto,
  marcar como "sob encomenda" / voltar a vender, mudar a ordem (↑ ↓) e excluir.
- **Fotos:** podem vir direto do celular; o painel corrige a rotação e reduz para 1000 px.
- **Segurança:** senha guardada com hash (`password_hash`), proteção CSRF em todos os formulários,
  bloqueio de 15 min após 5 senhas erradas e saída automática após 2 h sem uso.
- **Esqueceu a senha?** Apague `storage/admin.json` e faça o primeiro acesso de novo (os produtos não são afetados).

Os produtos ficam em `storage/produtos.json` (criado na primeira visita a partir de `config/produtos.php`).
**Faça backup** desse arquivo e da pasta `assets/img/produtos/` de vez em quando.

## O que editar

| O quê | Onde |
|---|---|
| Nome, slogan, textos de boas-vindas | `config/config.php` → `site` |
| Links do Instagram, TikTok, YouTube (vazio = esconde o botão) | `config/config.php` → `redes` |
| Número e mensagem do WhatsApp | `config/config.php` → `whatsapp` |
| Chave PIX, nome e cidade de quem recebe | `config/config.php` → `pagamento.pix_estatico` |
| Produtos e fotos | **pelo painel `/admin`** |
| Cores e fontes | `assets/css/style.css` (variáveis no topo, em `:root`) |

> **Fotos e preços atuais são de exemplo.** As fotos foram recortadas do mockup — troque pelas
> fotos reais (ideal: 800 × 890 px, formato 9:10) e ajuste preços e descrições.

### Dados sensíveis fora do Git (opcional)

Copie `config/config.local.exemplo.php` para `config/config.local.php` e coloque ali a chave PIX,
o WhatsApp e, no futuro, tokens de gateway. Esse arquivo sobrescreve o `config.php` e está no `.gitignore`.

## Como funciona a compra via PIX

1. A cliente clica em **Comprar via PIX** → `comprar.php?produto=...` (escolhe a quantidade).
2. **Gerar código PIX** cria um pedido com código curto (ex.: `#ALX7K2Q9`) e mostra:
   - QR Code e **PIX copia e cola** já com o valor e o código do pedido;
   - botão **Enviar comprovante**, que abre o WhatsApp com a mensagem pronta
     (pedido, produto, quantidade e total).
3. Cada pedido gerado fica registrado em `storage/pedidos.log` (uma linha por pedido, sem dados pessoais).

O modo atual (`pix_estatico`) gera o PIX direto na chave da Alice, seguindo o padrão BR Code do
Banco Central — **sem intermediário e sem taxa**. A única limitação é que o site não sabe sozinho
quando o pagamento caiu; por isso a confirmação é pelo comprovante no WhatsApp.

## Trocar o PIX por um gateway (Mercado Pago, Stripe…)

O pagamento está isolado em `src/Pagamento/`. As páginas só conversam com a interface
`GatewayPagamento`, então trocar de método **não exige mexer em `comprar.php` nem no layout**:

1. Crie uma classe em `src/Pagamento/` que implemente `GatewayPagamento`
   (ex.: `MercadoPagoPix.php`), chamando a API do gateway em `criarCobranca()`.
2. Devolva um `Cobranca` com o copia e cola e, se o gateway mandar, a imagem do QR Code
   e `confirmacaoAutomatica: true` (a página troca o "envie o comprovante" por "aguarde a confirmação").
3. Libere a linha correspondente em `FabricaGateway.php`.
4. Em `config/config.php`, mude `'gateway' => 'mercado_pago'` e adicione o bloco com o token
   (de preferência no `config.local.php`).

Esboço para o Mercado Pago (confira os campos na documentação oficial antes de usar):

```php
final class MercadoPagoPix implements GatewayPagamento
{
    public function __construct(private array $config) {}
    public function nome(): string { return 'mercado_pago'; }
    public function configurado(): bool { return !empty($this->config['access_token']); }

    public function criarCobranca(Pedido $pedido): Cobranca
    {
        // POST https://api.mercadopago.com/v1/payments  (payment_method_id = "pix")
        // resposta: point_of_interaction.transaction_data.qr_code / qr_code_base64
        $resposta = /* chamada HTTP com cURL */;
        $dados = $resposta['point_of_interaction']['transaction_data'];

        return new Cobranca(
            gateway: $this->nome(),
            copiaECola: $dados['qr_code'],
            qrCodeImagem: 'data:image/png;base64,' . $dados['qr_code_base64'],
            confirmacaoAutomatica: true,
            idExterno: (string) $resposta['id'],
        );
    }
}
```

Com gateway, o próximo passo natural é um `webhook.php` para receber a confirmação de pagamento
e atualizar o status do pedido (aí vale trocar o `pedidos.log` por uma tabela no MySQL).

## Estrutura

```
Alice/
├── index.php              página principal (marca, redes, produtos, contato)
├── comprar.php            resumo do produto → geração e exibição do PIX
├── admin/                 painel: login, lista, cadastro/edição de produtos, senha
├── config/
│   ├── config.php         textos, redes, WhatsApp, pagamento
│   └── produtos.php       catálogo inicial (depois: storage/produtos.json)
├── src/
│   ├── bootstrap.php      autoload + fuso horário
│   ├── helpers.php        funções auxiliares (e(), config(), formatar_reais()...)
│   ├── Pagamento/         GatewayPagamento, PixEstatico, PixBrCode, Pedido, Cobranca, FabricaGateway
│   ├── Produtos/          RepositorioProdutos (JSON)
│   └── Admin/             Autenticacao, UploadImagem
├── partials/              cabeçalho e rodapé compartilhados
├── storage/               produtos.json, admin.json, pedidos.log (bloqueado para acesso externo)
└── assets/                css, js, fontes, ícones e imagens
```

As pastas `config/`, `src/`, `partials/` e `storage/` têm `.htaccess` bloqueando acesso pelo navegador (Apache).

## Publicar

- Hospedagem com PHP 8.0 ou superior; envie a pasta inteira.
- Use **HTTPS** (o botão "Copiar código" depende dele fora do localhost).
- Ajuste `site.url` em `config/config.php` para o domínio final (usado na prévia do link no WhatsApp/Instagram).
- Garanta que `storage/` e `assets/img/produtos/` tenham permissão de escrita.

## Créditos

Fontes Quicksand e Sacramento (SIL Open Font License) · Ícones Bootstrap Icons (MIT) ·
Ícone Pix via Simple Icons (CC0) · QR Code: qrcode-generator de Kazuhiko Arase (MIT).
