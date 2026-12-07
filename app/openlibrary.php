<?php
// Only requests the fixed Open Library HTTPS endpoint. No user-supplied URL is fetched.
function remote_books(string $term): array {
    if ($term==='' || strlen($term)>120) throw new DomainException('Enter a search of 1–120 characters.');
    $url='https://openlibrary.org/search.json?'.http_build_query(['q'=>$term,'limit'=>12,'fields'=>'key,title,author_name,first_publish_year,number_of_pages_median,isbn,cover_i,subject']);
    $ctx=stream_context_create(['http'=>['timeout'=>8,'follow_location'=>0,'header'=>"User-Agent: BookShelf-CS4750/1.0\r\nAccept: application/json\r\n"]]);
    $raw=@file_get_contents($url,false,$ctx,0,3000000);
    if($raw===false) throw new DomainException('Open Library is unavailable. Try again or search the local catalog.');
    $data=json_decode($raw,true); if(!is_array($data['docs']??null)) throw new DomainException('Invalid catalog response.');
    $out=[];
    foreach($data['docs'] as $r){
        $key=basename((string)($r['key']??'')); if(!preg_match('/^OL[0-9]+W$/D',$key)) continue;
        $title=trim((string)($r['title']??'')); if($title===''||strlen($title)>255) continue;
        $isbn=null; foreach(($r['isbn']??[]) as $i) if(is_string($i)&&preg_match('/^(?:[0-9]{13}|[0-9]{9}[0-9X])$/D',$i)){ $isbn=$i; break; }
        $authors=[]; foreach(array_slice((array)($r['author_name']??[]),0,8) as $a) if(is_string($a)&&trim($a)!==''&&strlen($a)<=120) $authors[]=trim($a);
        $genres=[]; foreach(array_slice((array)($r['subject']??[]),0,12) as $g) if(is_string($g)&&trim($g)!==''&&strlen($g)<=60) $genres[]=trim($g);
        $pages=filter_var($r['number_of_pages_median']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
        $year=filter_var($r['first_publish_year']??null,FILTER_VALIDATE_INT);
        $cover=filter_var($r['cover_i']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $out[$key]=['key'=>$key,'title'=>$title,'isbn'=>$isbn,'authors'=>array_values(array_unique($authors?:['Unknown author'])),'genres'=>array_slice(array_values(array_unique($genres?:['Unclassified'])),0,3),'year'=>$year===false?null:$year,'pages'=>$pages===false?null:$pages,'cover'=>$cover===false?null:'https://covers.openlibrary.org/b/id/'.$cover.'-M.jpg'];
    }
    return $out;
}
function import_book(array $r): int {
    // A duplicate work/ISBN reuses the existing book instead of creating a second row.
    $found=one('SELECT book_id FROM Book WHERE external_catalog_id=? OR (isbn IS NOT NULL AND isbn=?) ORDER BY (external_catalog_id=?) DESC LIMIT 1',[$r['key'],$r['isbn'],$r['key']]);
    if($found) return (int)$found['book_id'];
    query('INSERT INTO Book(isbn,title,publication_year,page_count,cover_url,external_catalog_id) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE book_id=LAST_INSERT_ID(book_id)',[$r['isbn'],$r['title'],$r['year'],$r['pages'],$r['cover'],$r['key']]);
    $id=(int)db()->lastInsertId();
    foreach($r['authors'] as $a){
        $row=one('SELECT author_id FROM Author WHERE name=? ORDER BY author_id LIMIT 1',[$a]);
        if(!$row){query('INSERT INTO Author(name) VALUES(?)',[$a]); $aid=(int)db()->lastInsertId();}else $aid=(int)$row['author_id'];
        query('INSERT INTO BookAuthor(book_id,author_id) VALUES(?,?) ON DUPLICATE KEY UPDATE author_id=VALUES(author_id)',[$id,$aid]);
    }
    foreach($r['genres'] as $g){
        query('INSERT INTO Genre(name) VALUES(?) ON DUPLICATE KEY UPDATE genre_id=LAST_INSERT_ID(genre_id)',[$g]); $gid=(int)db()->lastInsertId();
        query('INSERT INTO BookGenre(book_id,genre_id) VALUES(?,?) ON DUPLICATE KEY UPDATE genre_id=VALUES(genre_id)',[$id,$gid]);
    }
    return $id;
}
