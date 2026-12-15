# FM Sertão Central 104,9 — Site

Site estático, moderno e responsivo da rádio FM Sertão Central 104,9.

## Estrutura

```
index.html          Página principal
css/style.css       Estilos (cores da logomarca: verde e amarelo/ouro)
js/config.js        Configurações: URL do streaming, WhatsApp e grade de programação
js/main.js          Player ao vivo, menu, programação e formulário de pedidos
assets/img/         Logomarca e favicon
```

## Configurar

Edite `js/config.js`:

- `streamUrl`: URL do streaming de áudio da rádio (Shoutcast, Icecast, Zeno etc.).
- `whatsapp`: número do estúdio com DDI e DDD, só números (ex.: `5588999999999`).
- `sponsors`: lista de apoiadores (nome, categoria, logo, link e `destaque: true` para apoiador master). Coloque as logos em `assets/img/apoiadores/`.
- `schedule`: grade de programação de segunda a sexta, sábado e domingo.

Em `index.html`, troque também os dados de contato (e-mail, endereço), os locutores e os links das redes sociais.

## Recursos

- Player ao vivo com play/pausa, volume e mini player fixo ao rolar a página
- "Tocando agora" automático conforme o horário da programação
- Grade de programação por dia com destaque do programa no ar
- Pedido de música e recados enviados pelo WhatsApp
- Aba de apoiadores com filtro por categoria, apoiadores master em destaque e botão "Quero ser apoiador"
- Layout responsivo (celular, tablet e desktop) e menu lateral no celular

## Publicar

Basta hospedar os arquivos em qualquer servidor estático (GitHub Pages, Netlify, Vercel, hospedagem comum).
Não precisa de build.
