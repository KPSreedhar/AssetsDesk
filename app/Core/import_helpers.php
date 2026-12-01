<?php
declare(strict_types=1);

/** Read CSV or XLSX (first worksheet) without requiring an extra Composer package. */
function itam_read_spreadsheet(string $path, string $extension): array {
    if ($extension === 'csv') {
        $h=fopen($path,'rb'); if(!$h) throw new RuntimeException('Unable to read uploaded CSV.');
        $first=fgets($h); if($first===false){fclose($h);return [];}
        $enc=function_exists('mb_detect_encoding')?(mb_detect_encoding($first,['UTF-8','Windows-1252','ISO-8859-1'],true) ?: 'UTF-8'):'UTF-8';
        rewind($h); $rows=[];
        while(($row=fgetcsv($h))!==false){$rows[]=array_map(fn($v)=>trim(function_exists('mb_convert_encoding')?mb_convert_encoding((string)$v,'UTF-8',$enc):(string)$v), $row);}
        fclose($h); return $rows;
    }
    if ($extension !== 'xlsx' || !class_exists(ZipArchive::class)) throw new RuntimeException('Upload an .xlsx or .csv file. XLSX reading requires the PHP ZIP extension enabled in XAMPP.');
    $zip=new ZipArchive(); if($zip->open($path)!==true) throw new RuntimeException('The XLSX file is invalid or cannot be opened.');
    $workbook=$zip->getFromName('xl/workbook.xml');$rels=$zip->getFromName('xl/_rels/workbook.xml.rels');
    if($workbook===false||$rels===false){$zip->close();throw new RuntimeException('The XLSX workbook structure is incomplete.');}
    $wb=simplexml_load_string($workbook);$rl=simplexml_load_string($rels);
    $sheets=$wb->xpath('//*[local-name()="sheet"]');$first=$sheets[0]??null;if(!$first){$zip->close();return [];}
    $rid='';foreach($first->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships') as $k=>$v)if($k==='id')$rid=(string)$v;
    $target=null;$relationships=$rl->xpath('//*[local-name()="Relationship"]');
    foreach($relationships as $rel)if((string)$rel['Id']===$rid)$target=(string)$rel['Target'];
    if(!$target){$zip->close();throw new RuntimeException('Cannot locate the first worksheet in this XLSX file.');}
    $sheetPath=str_starts_with($target,'/')?ltrim($target,'/'):'xl/'.ltrim(str_replace('../','',$target),'/');$xml=$zip->getFromName($sheetPath);
    if($xml===false){$zip->close();throw new RuntimeException('The first worksheet could not be read.');}
    $shared=[];$ss=$zip->getFromName('xl/sharedStrings.xml');
    if($ss!==false){$sx=simplexml_load_string($ss);foreach($sx->xpath('//*[local-name()="si"]') as $si){$texts=$si->xpath('.//*[local-name()="t"]');$text='';foreach($texts as $node)$text.=(string)$node;$shared[]=$text;}}
    $sx=simplexml_load_string($xml);$rows=[];
    foreach($sx->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') as $row){$values=[];foreach($row->xpath('./*[local-name()="c"]') as $cell){
        $ref=(string)$cell['r'];preg_match('/^[A-Z]+/',$ref,$m);$letters=$m[0]??'A';$col=0;foreach(str_split($letters) as $ch)$col=$col*26+(ord($ch)-64);$col--;
        $type=(string)$cell['t'];$vn=$cell->xpath('./*[local-name()="v"]');$v=(string)($vn[0]??'');
        if($type==='s')$v=$shared[(int)$v]??'';
        elseif($type==='inlineStr'){$tn=$cell->xpath('.//*[local-name()="t"]');$v=(string)($tn[0]??'');}
        $values[$col]=trim((string)$v);
    }if($values){$max=max(array_keys($values));$line=[];for($i=0;$i<=$max;$i++)$line[]=$values[$i]??'';$rows[]=$line;}}
    $zip->close();return $rows;
}
function itam_header_key(string $s): string {
    // Excel-generated UTF-8 CSV files commonly start with a BOM. Remove it
    // before normalizing, otherwise the first header becomes "_asset_tag".
    $s = str_replace(["\xEF\xBB\xBF", "\xFF\xFE", "\xFE\xFF"], '', $s);
    // Remove common invisible Unicode formatting characters as well.
    $s = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $s) ?? $s;
    $s = trim($s);
    $s = strtolower($s);
    return trim(preg_replace('/[^a-z0-9]+/', '_', $s) ?? '', '_');
}
function itam_date_value(string $v): ?string {
    $v=trim($v);if($v==='')return null;
    if(is_numeric($v) && (float)$v>20000 && (float)$v<80000){$d=(new DateTimeImmutable('1899-12-30'))->modify('+'.(int)$v.' days');return $d->format('Y-m-d');}
    foreach(['Y-m-d','d/m/Y','d-m-Y','m/d/Y','d-M-Y','d M Y'] as $fmt){$d=DateTime::createFromFormat('!'.$fmt,$v);if($d&&$d->format($fmt)===$v)return $d->format('Y-m-d');}
    $ts=strtotime($v);return $ts!==false?date('Y-m-d',$ts):null;
}
function itam_lookup_id(PDO $pdo,string $table,string $name, bool $create=true): ?int {
    $name=trim($name);if($name==='')return null;
    if(!in_array($table,['asset_categories','vendors','locations','departments'],true))throw new RuntimeException('Invalid lookup table.');
    $s=$pdo->prepare("SELECT id FROM {$table} WHERE name=? LIMIT 1");$s->execute([$name]);$id=$s->fetchColumn();
    if($id)return (int)$id;if(!$create)return null;
    if($table==='asset_categories')$pdo->prepare('INSERT INTO asset_categories(name) VALUES(?)')->execute([$name]);
    elseif($table==='vendors')$pdo->prepare('INSERT INTO vendors(name) VALUES(?)')->execute([$name]);
    elseif($table==='locations')$pdo->prepare('INSERT INTO locations(name,is_active) VALUES(?,1)')->execute([$name]);
    else $pdo->prepare('INSERT INTO departments(name) VALUES(?)')->execute([$name]);
    return (int)$pdo->lastInsertId();
}
