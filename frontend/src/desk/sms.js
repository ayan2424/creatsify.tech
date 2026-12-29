function smsEstimate(text) {
  const basic =
    '@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';
  const extension = '^{}\\[~]|€\f';
  let units = 0;
  for (const char of text) {
    if (basic.includes(char)) units++;
    else if (extension.includes(char)) units += 2;
    else
      return {
        kind: 'Unicode',
        units: text.length,
        segments: Math.ceil(text.length / (text.length > 70 ? 67 : 70)),
      };
  }
  return { kind: 'GSM-7', units, segments: Math.ceil(units / (units > 160 ? 153 : 160)) };
}

if (typeof module !== 'undefined') module.exports = smsEstimate;
