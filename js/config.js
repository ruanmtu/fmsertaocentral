/*
 * Configurações da rádio — edite aqui sem mexer no resto do código.
 */
window.RADIO_CONFIG = {
  // URL do streaming (Shoutcast / Icecast / Zeno etc). Substitua pela URL real da rádio.
  streamUrl: "https://SEU-SERVIDOR-DE-STREAMING/stream",

  // Número do WhatsApp do estúdio com DDI + DDD, só números. Ex.: 5588999999999
  whatsapp: "5500000000000",

  // Grade de programação. Horários no formato HH:MM (24h).
  schedule: {
    semana: [
      { start: "05:00", end: "07:00", title: "Madrugada Sertaneja", host: "Programação musical" },
      { start: "07:00", end: "09:00", title: "Bom Dia Sertão", host: "João Silva" },
      { start: "09:00", end: "12:00", title: "Sertão em Foco", host: "Maria Clara" },
      { start: "12:00", end: "13:00", title: "Jornal 104,9", host: "Equipe de jornalismo" },
      { start: "13:00", end: "17:00", title: "Tarde Show", host: "Pedro Alves" },
      { start: "17:00", end: "19:00", title: "Forró da Hora", host: "Programação musical" },
      { start: "19:00", end: "22:00", title: "Noite Romântica", host: "Ana Lúcia" },
      { start: "22:00", end: "05:00", title: "Sertão Madrugada", host: "Programação musical" }
    ],
    sabado: [
      { start: "06:00", end: "09:00", title: "Sábado no Campo", host: "João Silva" },
      { start: "09:00", end: "12:00", title: "Top 104,9", host: "Maria Clara" },
      { start: "12:00", end: "18:00", title: "Sabadão Forrozeiro", host: "Pedro Alves" },
      { start: "18:00", end: "23:00", title: "Balada Sertão", host: "Programação musical" },
      { start: "23:00", end: "06:00", title: "Sertão Madrugada", host: "Programação musical" }
    ],
    domingo: [
      { start: "06:00", end: "09:00", title: "Domingo de Fé", host: "Programação religiosa" },
      { start: "09:00", end: "12:00", title: "Raízes do Sertão", host: "João Silva" },
      { start: "12:00", end: "18:00", title: "Domingão 104,9", host: "Maria Clara" },
      { start: "18:00", end: "22:00", title: "Flashback", host: "Ana Lúcia" },
      { start: "22:00", end: "06:00", title: "Sertão Madrugada", host: "Programação musical" }
    ]
  }
};
