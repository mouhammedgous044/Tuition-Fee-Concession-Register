<?php
// Standalone A4 PDF writer. Embed the project's local DM Sans font.
function approval_pdf(array $a): string {
    $font=file_get_contents(ROOT_DIR.'/assets/DMSans_400Regular.ttf');
    $metrics=json_decode(file_get_contents(__DIR__.'/metrics.json'),true,512,JSON_THROW_ON_ERROR);
    if (!$font || !$metrics) throw new RuntimeException('Missing approval letter assets.');
    $navy='0.06 0.18 0.28';
    $teal='0 0.42 0.37';
    $muted='0.30 0.39 0.47';
    $content='';
    $used=[];
    $box=function($x,$y,$w,$h,$color) use (&$content) {
        $content.="$color rg $x $y $w $h re f\n";
    };
    $title=function($x,$y,$size,$color,$literal) use (&$content) {
        $content.="BT $color rg /B $size Tf $x $y Td <".bin2hex($literal)."> Tj ET\n";
    };
    $value=function($x,$y,$text,$width=335,$size=12) use (&$content,&$used,$metrics,$navy){
        $line=''; $w=0;
        foreach(preg_split('//u',(string)$text,-1,PREG_SPLIT_NO_EMPTY) as $ch) {
            [$gid,$advance,$unicode]=$metrics[$ch]??$metrics['?'];
            $used[$gid]=[$advance,$unicode];
            if ($w+$advance*$size/1000>$width) {
                $content.="BT $navy rg /F $size Tf $x $y Td <$line> Tj ET\n";
                $y-=16; $w=0; $line='';
            }
            $line.=sprintf('%04X',$gid);
            $w+=$advance*$size/1000;
        }
        $content.="BT $navy rg /F $size Tf $x $y Td <$line> Tj ET\n";
        return $y;
    };
    $box(0,708,595,134,$navy);
    $title(42,800,11,'0.64 0.94 0.86','TUITION FEE CONCESSION REGISTER');
    $title(42,759,27,'1 1 1','Concession approval letter');
    $title(42,730,10,'1 1 1','CLASSROOM DEMO   /   SAMPLE DOCUMENT');
    $title(42,670,11,$teal,'APPLICATION REFERENCE');
    $value(42,648,$a['reference_no']);
    $title(401,670,11,$teal,'DECISION DATE');
    $value(401,648,nice_date($a['decision_date']));
    $box(42,554,511,66,'0.90 0.97 0.95');
    $box(42,554,4,66,$teal);
    $title(58,593,11,$teal,'DECISION');
    $title(58,572,16,$navy,'Approved');
    $title(277,593,11,$teal,'CONCESSION AMOUNT');
    $value(277,572,$a['concession_amount']===null?'Amount not specified':'INR '.number_format((float)$a['concession_amount'],2),250,15);
    $title(42,519,15,$navy,'Student and application details');
    $y=487;
    foreach(['Student name'=>$a['student_name'],'Student ID'=>$a['code'],'Course'=>$a['course'],
        'Academic year'=>$a['academic_year']?:'Not recorded','Category'=>$a['applicant_category'],
        'Application date'=>nice_date($a['application_date']),'Approving authority'=>$a['approving_authority']] as $label=>$v){
        $box(42,$y+16,511,0.6,'0.83 0.88 0.90');
        $title(42,$y,11,$muted,$label);
        $y=$value(195,$y,$v,357,11)-32;
    }
    $title(42,76,11,$teal,'For project demonstration only');
    $value(42,55,'This sample records a demo decision. It is not an official fee waiver or payment receipt.',515,11);
    $stream=fn($bytes,$extra='')=>'<< /Length '.strlen($bytes)." $extra >>\nstream\n".$bytes."\nendstream";
    $widths=''; $mapping='';
    foreach($used as $gid=>[$width,$unicode]){
        $widths.="$gid [$width] ";
        $mapping.=sprintf("<%04X> <%04X>\n",$gid,$unicode);
    }
    $map="/CIDInit /ProcSet findresource begin 12 dict begin begincmap\n/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n/CMapName /DemoUnicode def /CMapType 2 def\n1 begincodespacerange <0000> <FFFF> endcodespacerange\n".count($used)." beginbfchar\n".$mapping."endbfchar\nendcmap CMapName currentdict /CMap defineresource pop end end";
    $objects=[
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /B 4 0 R /F 5 0 R >> >> /Contents 10 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        '<< /Type /Font /Subtype /Type0 /BaseFont /DMSans-Regular /Encoding /Identity-H /DescendantFonts [6 0 R] /ToUnicode 9 0 R >>',
        "<< /Type /Font /Subtype /CIDFontType2 /BaseFont /DMSans-Regular /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor 7 0 R /CIDToGIDMap /Identity /W [$widths] >>",
        '<< /Type /FontDescriptor /FontName /DMSans-Regular /Flags 32 /FontBBox [-500 -350 1600 1150] /ItalicAngle 0 /Ascent 950 /Descent -250 /CapHeight 700 /StemV 80 /FontFile2 8 0 R >>',
        $stream($font,'/Length1 '.strlen($font)),$stream($map),$stream($content)
    ];
    $pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $count=count($objects)+1;
    $xref="xref\n0 $count\n0000000000 65535 f \n";
    foreach($objects as $i=>$object){
        $xref.=sprintf("%010d 00000 n \n",strlen($pdf));
        $pdf.=($i+1)." 0 obj\n$object\nendobj\n";
    }
    return $pdf.$xref."trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
}

// Store the actual PDF in the same transaction as the approval.
function letter_for(int $id): array {
    $a=select_row("SELECT a.*,s.student_id AS code,s.student_name,s.course,s.academic_year
       FROM applications a JOIN students s ON s.id=a.student_id WHERE a.id=? AND a.status='Approved' FOR UPDATE",[$id]);
    if(!$a || (student_logged_in() && (int)$a['student_id']!==(int)$_SESSION['student_record_id'])) return [];
    $saved=select_row('SELECT filename,document_pdf FROM approval_letters WHERE application_id=?',[$id]);
    if($saved) return $saved;
    $name='Approval_'.preg_replace('/[^A-Za-z0-9_-]/','_',$a['code']).'_'.$a['reference_no'].'.pdf';
    $pdf=approval_pdf($a);
    db()->prepare('INSERT INTO approval_letters(application_id,filename,document_pdf) VALUES(?,?,?)')->execute([$id,$name,$pdf]);
    return ['filename'=>$name,'document_pdf'=>$pdf];
}
