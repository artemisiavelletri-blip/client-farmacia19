<?php
namespace App\Services\F19Assistant;

/** The shared web/app response pipeline. Only temporary commercial filters leave this function. */
final class Reply
{
    public function __construct(private Classifier $classifier, private Catalog $catalog) {}

    public function respond(string $m, array $context, object $s): array
    {
        $pack=fn(array $body,array $next)=>['body'=>$body,'context'=>$next];
        if($blocked=Conversation::privateOrMedical($m))
            return $pack(['text'=>$blocked,'products'=>[],'remember'=>false],$context);
        if(NamedProductQuery::pregnancyTestLookup($m)){
            $known=$this->catalog->findNamed('test gravidanza');
            $cards=$known['products']??[];
            $text=!$cards?'Non ho trovato test di gravidanza nel catalogo.':
                (($known['unavailable']??false)?'Ho trovato questi test di gravidanza, al momento non acquistabili:':'Ecco i test di gravidanza che ho trovato nel catalogo:');
            return $pack(['text'=>$text,'products'=>$cards,'remember'=>false],[]);
        }
        if($topics=Conversation::topics($m))
            return $pack(Conversation::answerTopics($topics,$s)+['remember'=>true],$context);
        if($named=$this->catalog->findNamed($m)){
            $text=$named['unavailable']?'Ho trovato il prodotto nel catalogo, ma al momento non è acquistabile.':
                (in_array(false,array_column($named['products'],'available'),true)?'Ho trovato questi prodotti nel nostro catalogo:':'Sì, ho trovato questi prodotti disponibili nel nostro catalogo:');
            return $pack(['text'=>$text,'products'=>$named['products'],'remember'=>true],$named['filter']);
        }
        $filter=$this->classifier->classify($m,$context,$s);
        if($filter['intent']!=='catalog')
            return $pack(Conversation::answer($filter['intent'],$s)+['remember'=>!in_array($filter['intent'],['medical','other'],true)],$context);
        if(Conversation::privateOrMedical($filter['query'].' '.$filter['brand']))
            return $pack(['text'=>Conversation::MEDICAL,'remember'=>false],$context);
        if($filter['query']===''&&$filter['brand']===''&&!$filter['offers']&&!$filter['new_only'])
            return $pack(['text'=>'Quale tipo di prodotto o brand stai cercando?','remember'=>true],$context);
        if($filter['max_price']>0&&$filter['min_price']>$filter['max_price'])
            return $pack(['text'=>'Indica un intervallo di prezzo valido.','remember'=>true],$context);
        $result=$this->catalog->search($filter);
        $list=$result['products'];
        $text=$list?($result['similar']?'Ho trovato questi prodotti simili disponibili:':'Ecco alcuni prodotti disponibili che corrispondono alla ricerca:'):'Non ho trovato prodotti disponibili con questi filtri. Prova a cambiare brand, nome o budget.';
        if($filter['max_price']>0)$text.=' Budget massimo: € '.number_format($filter['max_price'],2,',','.').'.';
        return $pack(['text'=>$text,'products'=>$list,'remember'=>true],$filter);
    }
}
