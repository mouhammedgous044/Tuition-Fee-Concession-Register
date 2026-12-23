<?php
// All writes lock the application before the document rows, like the review form.
function attach_files(PDO $pdo,int $sid,bool $samples): void {
    $map=[
        'College Identity / Staff Category Proof'=>'STU001_Identity_and_Staff_Category_Sample.pdf',
        'Concession Application Form'=>'STU001_Concession_Application_Form.pdf',
        'Supporting Document'=>'STU001_Supporting_Document.pdf'
    ];
    $dir=ROOT_DIR.'/uploads/private/';
    $created=[];
    $remove=[];
    $pdo->beginTransaction();
    try {
        $app=select_row("SELECT a.id,a.status,s.student_id AS code FROM applications a JOIN students s ON s.id=a.student_id WHERE a.student_id=? FOR UPDATE",[$sid]);
        if (!$app || $app['status']!=='Pending Verification') throw new DomainException('The application is locked for review.');
        if ($samples && $app['code']!==STUDENT_LOGIN) throw new DomainException('These files belong to the demo account.');
        if (!is_dir($dir) || !is_writable($dir)) throw new DomainException('Make sure the uploads/private folder is writable in XAMPP.');
        $sql="SELECT d.*,t.document_name FROM application_documents d JOIN document_types t ON t.id=d.document_type_id
              WHERE d.application_id=? AND d.status='Pending'";
        $params=[$app['id']];
        if ($samples) {
            $sql.=' AND d.stored_name IS NULL';
        } else {
            $sql.=' AND d.id=?';
            $params[]=(int)field('document_id');
        }
        $q=$pdo->prepare($sql.' FOR UPDATE');
        $q->execute($params);
        $docs=$q->fetchAll();
        if (!$docs) throw new DomainException('There are no matching documents to upload. Check the latest status.');
        foreach($docs as $doc) {
            if ($samples) {
                $name=$map[$doc['document_name']]??'';
                $source=ROOT_DIR.'/samples/'.$name;
                if (!$name || !is_file($source)) throw new DomainException('Copy the samples folder from the ZIP, or upload a file manually.');
                $mime='application/pdf';
                $ext='pdf';
            } else {
                $file=$_FILES['document']??[];
                if (($file['error']??1)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                    throw new DomainException('Choose a valid file within the upload limit.');
                }
                $source=$file['tmp_name'];
                $name=basename($file['name']);
                if(strlen($name)>255) throw new DomainException('Shorten the file name and try again.');
                $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
                $types=['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
                $mime=file_get_contents($source,false,null,0,5)==='%PDF-'?'application/pdf':(@getimagesize($source)['mime']??'');
                if (!$mime || ($types[$ext]??null)!==$mime) throw new DomainException('Choose a PDF, JPG or PNG with a matching file extension.');
            }
            $size=filesize($source);
            if (!$size || $size>5*1024*1024) throw new DomainException('Choose a file up to 5 MB.');
            $stored=bin2hex(random_bytes(20)).'.'.$ext;
            $path=$dir.$stored;
            $created[]=$path;
            $ok=$samples?copy($source,$path):move_uploaded_file($source,$path);
            if (!$ok) throw new DomainException('The upload could not be saved. Check the uploads/private folder.');
            $pdo->prepare('UPDATE application_documents SET original_name=?,stored_name=?,mime_type=?,file_size=?,uploaded_at=NOW(),remarks=NULL WHERE id=?')
                ->execute([$name,$stored,$mime,$size,$doc['id']]);
            if ($doc['stored_name']) $remove[]=$dir.basename($doc['stored_name']);
        }
        $pdo->commit();
        foreach($remove as $old) if (is_file($old)) @unlink($old);
        flash($samples?'Sample PDFs attached. The administrator can now review them.':'Document uploaded.');
    } catch(Throwable $e) {
        if($pdo->inTransaction()) $pdo->rollBack();
        foreach($created as $new) if (is_file($new)) @unlink($new);
        if($e instanceof DomainException) flash($e->getMessage(),'danger');
        else throw $e;
    }
}
