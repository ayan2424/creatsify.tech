function smsEstimate(text) {
    const basic = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
    const extension = '^{}\\[~]|€\f';
    let units = 0;
    for (const char of text) {
        if (basic.includes(char)) units++;
        else if (extension.includes(char)) units += 2;
        else return {kind:'Unicode',units:text.length,segments:Math.ceil(text.length/(text.length>70?67:70))};
    }
    return {kind:'GSM-7',units,segments:Math.ceil(units/(units>160?153:160))};
}

if (typeof document !== 'undefined') {
    const log = document.querySelector('.conversation-log');
    log.scrollTop = log.scrollHeight;
    const field = document.querySelector('.sms-compose textarea');
    const picker = document.querySelector('.sms-compose select');
    if (field) {
        const estimate = () => {
            const {kind,units,segments} = smsEstimate(field.value.trim());
            document.querySelector('.sms-compose output').textContent =
                kind+' · '+units+' units · ~'+segments+' segment'+(segments===1?'':'s');
        };
        picker.onchange = () => {
            if (picker.value && (!field.value || confirm('Replace the current message?'))) field.value = picker.value;
            picker.selectedIndex = 0;
            field.focus();
            estimate();
        };
        field.oninput = estimate;
        estimate();
    }
}
if (typeof module !== 'undefined') module.exports = smsEstimate;
