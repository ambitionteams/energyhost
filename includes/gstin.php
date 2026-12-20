<?php
/**
 * GSTIN offline validation (format + state code + check digit). No internet needed.
 * Passing this does NOT prove the GSTIN is registered/active — that is checked separately (n8n / API).
 */
const EH_GST_CHARS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
const EH_GST_STATES = ['01','02','03','04','05','06','07','08','09','10','11','12','13','14','15','16','17','18','19','20',
    '21','22','23','24','25','26','27','29','30','31','32','33','34','35','36','37','38','97'];

/** Expected 15th character for the first 14 characters. */
function gstin_check_char(string $first14): string {
    $sum = 0;
    for ($i = 0; $i < 14; $i++) {
        $v = strpos(EH_GST_CHARS, $first14[$i]);
        $p = $v * (($i % 2) ? 2 : 1);           // weights 1,2,1,2,…
        $sum += intdiv($p, 36) + ($p % 36);     // fold back into base 36
    }
    return EH_GST_CHARS[(36 - ($sum % 36)) % 36];
}

/** Returns [ok(bool), reason(string)]. */
function gstin_validate(string $g): array {
    $g = strtoupper(trim($g));
    if (!preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $g)) return [false, 'GSTIN must be 15 characters in the format 22AAAAA0000A1Z5.'];
    if (!in_array(substr($g, 0, 2), EH_GST_STATES, true)) return [false, 'The first two digits are not a valid state code.'];
    if (gstin_check_char(substr($g, 0, 14)) !== $g[14]) return [false, 'This GSTIN is not valid (check digit does not match). Please re-check it.'];
    return [true, 'ok'];
}

const EH_GST_STATE_NAMES = ['01'=>'Jammu and Kashmir','02'=>'Himachal Pradesh','03'=>'Punjab','04'=>'Chandigarh','05'=>'Uttarakhand','06'=>'Haryana','07'=>'Delhi','08'=>'Rajasthan','09'=>'Uttar Pradesh','10'=>'Bihar','11'=>'Sikkim','12'=>'Arunachal Pradesh','13'=>'Nagaland','14'=>'Manipur','15'=>'Mizoram','16'=>'Tripura','17'=>'Meghalaya','18'=>'Assam','19'=>'West Bengal','20'=>'Jharkhand','21'=>'Odisha','22'=>'Chhattisgarh','23'=>'Madhya Pradesh','24'=>'Gujarat','25'=>'Daman and Diu','26'=>'Dadra and Nagar Haveli and Daman and Diu','27'=>'Maharashtra','29'=>'Karnataka','30'=>'Goa','31'=>'Lakshadweep','32'=>'Kerala','33'=>'Tamil Nadu','34'=>'Puducherry','35'=>'Andaman and Nicobar Islands','36'=>'Telangana','37'=>'Andhra Pradesh','38'=>'Ladakh','97'=>'Other Territory'];
const EH_PAN_TYPES = ['P'=>'Individual / Proprietor','C'=>'Company','F'=>'Firm / LLP','H'=>'HUF','A'=>'Association of Persons','T'=>'Trust','B'=>'Body of Individuals','L'=>'Local Authority','J'=>'Artificial Juridical Person','G'=>'Government'];

/** Offline facts that can be read from a valid GSTIN (no name or city — those need a lookup). */
function gstin_decode(string $g): array {
    $g = strtoupper(trim($g)); $pan = substr($g, 2, 10);
    return ['state_code' => substr($g, 0, 2), 'state' => EH_GST_STATE_NAMES[substr($g, 0, 2)] ?? 'Unknown',
            'pan' => $pan, 'entity_type' => EH_PAN_TYPES[$pan[3]] ?? 'Unknown', 'name_initial' => $pan[4], 'registration_no' => $g[12]];
}