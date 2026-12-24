<?php
declare(strict_types=1);

function us_directory_cache_dir(): string {
    $sharedTemp=realpath(dirname(__DIR__,3).'/temp');
    $dir=($sharedTemp?:__DIR__.'/../finbert/cache').'/marketsense-company-directory';
    if(!is_dir($dir))@mkdir($dir,0777,true);
    return $dir;
}

function us_directory_file(string $name,string $url): ?string {
    $file=us_directory_cache_dir().'/'.$name;
    if(is_file($file)&&filesize($file)>1000&&filemtime($file)>time()-86400)return $file;

    $ch=curl_init($url);
    curl_setopt_array($ch,[
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_FOLLOWLOCATION=>true,
        CURLOPT_CONNECTTIMEOUT=>4,
        CURLOPT_TIMEOUT=>8,
        CURLOPT_USERAGENT=>'MarketSense-Capstone/1.0'
    ]);
    $body=curl_exec($ch);
    $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    curl_close($ch);

    if($status===200&&is_string($body)&&strlen($body)>1000){
        @file_put_contents($file,$body,LOCK_EX);
        @chmod($file,0666);
        return $file;
    }

    // Keep using a stale directory and delay another download attempt for 24 hours.
    if(is_file($file)&&filesize($file)>1000){
        @touch($file);
        return $file;
    }
    return null;
}

function clean_security_name(string $name): string {
    $name=(string)preg_replace('/\s+-\s+(American Depositary Shares.*)$/i','',$name);
    return trim((string)preg_replace('/\s*(?:-|–)?\s*(?:Class [A-Z] )?Common Stock$/i','',$name));
}

function allowed_security(string $name,string $etf,string $test): bool {
    return $etf==='N'&&$test==='N'&&!preg_match('/\b(warrant|warrants|unit|units|right|rights|preferred|preference|bond|notes due|fund|trust|depositary shares?)\b/i',$name);
}

function us_company_directory(): array {
    static $rows;
    if($rows!==null)return $rows;

    $nasdaq=us_directory_file('nasdaqlisted.txt','https://www.nasdaqtrader.com/dynamic/SymDir/nasdaqlisted.txt');
    $other=us_directory_file('otherlisted.txt','https://www.nasdaqtrader.com/dynamic/SymDir/otherlisted.txt');
    $cacheFile=us_directory_cache_dir().'/companies-v1.json';
    $sourceModified=max($nasdaq&&is_file($nasdaq)?filemtime($nasdaq):0,$other&&is_file($other)?filemtime($other):0);

    if(is_file($cacheFile)&&filesize($cacheFile)>1000&&filemtime($cacheFile)>=$sourceModified){
        $cached=json_decode((string)file_get_contents($cacheFile),true);
        if(is_array($cached)&&$cached){
            $rows=$cached;
            return $rows;
        }
    }

    $indexed=[];
    if($nasdaq&&($handle=fopen($nasdaq,'r'))){
        fgetcsv($handle,0,'|');
        while(($record=fgetcsv($handle,0,'|'))!==false){
            if(count($record)<8||$record[0]==='File Creation Time'||!allowed_security($record[1],$record[6],$record[3])||$record[4]!=='N')continue;
            $indexed[$record[0]]=['ticker'=>$record[0],'name'=>clean_security_name($record[1]),'exchange'=>'NASDAQ'];
        }
        fclose($handle);
    }
    if($other&&($handle=fopen($other,'r'))){
        fgetcsv($handle,0,'|');
        while(($record=fgetcsv($handle,0,'|'))!==false){
            if(count($record)<8||$record[0]==='File Creation Time'||$record[2]!=='N'||!allowed_security($record[1],$record[4],$record[6]))continue;
            $ticker=$record[3]?:$record[0];
            $indexed[$ticker]=['ticker'=>$ticker,'name'=>clean_security_name($record[1]),'exchange'=>'NYSE'];
        }
        fclose($handle);
    }

    $rows=array_values($indexed);
    if($rows){
        @file_put_contents($cacheFile,json_encode($rows,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE),LOCK_EX);
        @chmod($cacheFile,0666);
    }
    return $rows;
}

function search_us_companies(string $query,int $limit=20): array {
    $q=mb_strtolower(trim($query));
    if(mb_strlen($q)<2)return [];
    $directory=us_company_directory();$terms=[$q];$hasPhrase=false;
    foreach($directory as $company)if(str_contains(mb_strtolower($company['ticker']),$q)||str_contains(mb_strtolower($company['name']),$q)){$hasPhrase=true;break;}
    if(!$hasPhrase)$terms=array_values(array_filter(preg_split('/[\s,]+/u',$q)?:[],fn($term)=>mb_strlen($term)>=2));
    $matches=[];
    foreach($directory as $company){
        $ticker=mb_strtolower($company['ticker']);$name=mb_strtolower($company['name']);$hit=null;
        foreach($terms as $term)if(str_contains($ticker,$term)||str_contains($name,$term)){$hit=$term;break;}
        if($hit===null)continue;
        $company['rank']=$ticker===$hit?0:(str_starts_with($ticker,$hit)?1:(str_starts_with($name,$hit)?2:3));
        $matches[]=$company;
    }
    usort($matches,fn($a,$b)=>$a['rank']<=>$b['rank']?:strcmp($a['name'],$b['name']));
    return array_slice($matches,0,$limit);
}

function find_us_company(string $ticker,string $exchange): ?array {
    foreach(us_company_directory() as $company)if(strcasecmp($company['ticker'],$ticker)===0&&$company['exchange']===$exchange)return $company;
    return null;
}

