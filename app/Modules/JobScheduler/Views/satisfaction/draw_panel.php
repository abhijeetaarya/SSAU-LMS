<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>Panel Layout Designer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        html,body{height:100%;overflow:hidden;font-family:'Segoe UI',sans-serif}
        body{display:flex;flex-direction:column;background:#1e293b}

        .toolbar{background:#0d3b66;padding:7px 12px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;flex-shrink:0;z-index:20}
        .toolbar .btn{font-size:.7rem;padding:4px 10px;border-radius:6px;font-weight:600}
        .toolbar .sep{width:1px;height:22px;background:rgba(255,255,255,.15);margin:0 3px}
        .toolbar .am{background:#f5a623!important;border-color:#f5a623!important;color:#000!important}
        .toolbar .counter{font-size:.72rem;color:#f5a623;font-weight:700;white-space:nowrap}
        .toolbar label{font-size:.64rem;color:#94a3b8;margin:0}
        .toolbar select{font-size:.68rem;padding:2px 4px;border-radius:4px;border:1px solid #475569;background:#1e293b;color:#e2e8f0}

        .main-area{flex:1;display:flex;min-height:0;position:relative}
        .sidebar{width:150px;background:#0f172a;padding:8px;overflow-y:auto;flex-shrink:0;border-right:1px solid #1e293b;z-index:15}
        .sidebar-title{font-size:.66rem;text-transform:uppercase;letter-spacing:.05em;color:#64748b;font-weight:700;margin-bottom:6px}
        .panel-card{background:#1e293b;border:2px solid #334155;border-radius:6px;padding:6px;margin-bottom:5px;cursor:pointer;transition:all .15s;text-align:center}
        .panel-card:hover,.panel-card.selected{border-color:#f5a623;background:#1a2744}
        .panel-card .p-brand{font-size:.66rem;font-weight:700;color:#e2e8f0}
        .panel-card .p-model{font-size:.58rem;color:#94a3b8}
        .panel-card .p-size{font-size:.58rem;color:#f5a623;margin-top:1px}
        .panel-card .p-count{font-size:.56rem;color:#64748b;margin-top:1px}
        .sidebar-hint{font-size:.56rem;color:#475569;margin-top:6px;line-height:1.35}

        .map-wrap{flex:1;position:relative;min-height:0}
        #map{width:100%;height:100%}
        .panels-overlay{position:absolute;top:0;left:0;right:0;bottom:0;pointer-events:none;z-index:10}

        /* Row group */
        .rg{position:absolute;pointer-events:auto;cursor:move;user-select:none;touch-action:none}
        .rg.sel{z-index:5}

        /* Panel cell */
        .pc{
            position:absolute;
            background:linear-gradient(135deg,#1a1a2e 0%,#16213e 50%,#0f3460 100%);
            border:1px solid #2a4a7f;overflow:hidden;
        }
        .pc::before{
            content:'';position:absolute;inset:1px;
            background:
                repeating-linear-gradient(0deg,transparent,transparent 3px,rgba(255,255,255,.08) 3px,rgba(255,255,255,.08) 4px),
                repeating-linear-gradient(90deg,transparent,transparent 3px,rgba(255,255,255,.08) 3px,rgba(255,255,255,.08) 4px);
        }

        /* Row controls — floating above with good spacing */
        .rg .rc{
            position:absolute;bottom:calc(100% + 12px);left:50%;transform:translateX(-50%);
            display:none;background:rgba(13,59,102,.95);border-radius:8px;padding:4px 6px;
            white-space:nowrap;gap:5px;z-index:20;backdrop-filter:blur(4px);
            box-shadow:0 3px 12px rgba(0,0,0,.5);align-items:center;
        }
        .rg.sel .rc{display:flex}
        .rc .rb{
            width:26px;height:26px;border:none;border-radius:5px;cursor:pointer;
            display:flex;align-items:center;justify-content:center;font-size:11px;color:#fff;
            transition:transform .1s;
        }
        .rb:hover{transform:scale(1.15)}
        .rb-del{background:#ef4444}.rb-dup{background:#3b82f6}
        .rb-rem{background:#8b5cf6}
        .rc .angle-lbl{font-size:8px;color:#94a3b8;min-width:28px;text-align:center}

        /* Rotate handle — circular drag handle */
        .rg .rot-handle{
            position:absolute;top:-20px;right:-20px;width:18px;height:18px;
            border-radius:50%;background:#f59e0b;border:2px solid #fff;
            cursor:grab;display:none;z-index:21;
            box-shadow:0 2px 6px rgba(0,0,0,.4);
            align-items:center;justify-content:center;font-size:8px;color:#000;
        }
        .rg.sel .rot-handle{display:flex}
        .rot-handle:active{cursor:grabbing}

        /* Dashed line from center to handle */
        .rg .rot-line{
            position:absolute;top:-10px;right:calc(50% - 1px);width:2px;height:10px;
            background:repeating-linear-gradient(to bottom,#f59e0b 0,#f59e0b 2px,transparent 2px,transparent 4px);
            display:none;z-index:20;transform-origin:bottom center;
        }
        .rg.sel .rot-line{display:block}

        /* Row panel count badge */
        .rg .rcount{
            position:absolute;top:calc(100% + 4px);left:50%;transform:translateX(-50%);
            display:none;font-size:8px;color:#f5a623;font-weight:700;
            background:rgba(0,0,0,.6);padding:1px 5px;border-radius:4px;white-space:nowrap;
        }
        .rg.sel .rcount{display:block}

        @media(max-width:640px){
            .sidebar{width:100%;max-height:70px;flex-direction:row;display:flex;gap:4px;overflow-x:auto;overflow-y:hidden;border-right:none;border-bottom:1px solid #1e293b;padding:5px}
            .main-area{flex-direction:column}
            .panel-card{min-width:90px;flex-shrink:0;margin-bottom:0;padding:4px}
            .toolbar{padding:5px 8px;gap:3px}
            .toolbar .btn{font-size:.6rem;padding:3px 6px}
            .sidebar-hint{display:none}
        }
    </style>
</head>
<body>
<?php
$panelData = [];
$totalCount = 0;
foreach ($panels as $p) {
    $panelData[] = ['brand'=>$p['brand']??'','model'=>$p['model']??'','size'=>$p['size']??'','count'=>(int)($p['product_no']??0)];
    $totalCount += (int)($p['product_no'] ?? 0);
}
?>

<div class="toolbar">
    <a href="<?= site_url('customer-satisfaction/' . esc($encId)) ?>" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
    <div class="sep"></div>
    <button class="btn btn-outline-light btn-sm am" id="btnPan"><i class="fa-solid fa-hand me-1"></i>Pan</button>
    <button class="btn btn-outline-light btn-sm" id="btnPlace"><i class="fa-solid fa-solar-panel me-1"></i>Place</button>
    <div class="sep"></div>
    <label>Orient:</label>
    <select id="orient"><option value="L">Landscape</option><option value="P">Portrait</option></select>
    <div class="sep"></div>
    <button class="btn btn-outline-warning btn-sm" id="btnUndo" title="Undo last"><i class="fa-solid fa-rotate-left"></i></button>
    <button class="btn btn-outline-danger btn-sm" id="btnClear" title="Clear all"><i class="fa-solid fa-trash"></i></button>
    <div class="ms-auto d-flex align-items-center gap-2">
        <span class="counter"><i class="fa-solid fa-solar-panel me-1"></i><span id="cnt">0</span>/<?=$totalCount?></span>
        <button class="btn btn-success btn-sm" id="btnSave"><i class="fa-solid fa-check me-1"></i>Save</button>
    </div>
</div>

<div class="main-area">
    <div class="sidebar">
        <div class="sidebar-title"><i class="fa-solid fa-solar-panel me-1"></i>Panels</div>
        <?php foreach($panelData as $i=>$pd): ?>
        <div class="panel-card<?=$i===0?' selected':''?>" data-idx="<?=$i?>">
            <div class="p-brand"><?=esc($pd['brand'])?></div>
            <div class="p-model"><?=esc($pd['model'])?></div>
            <div class="p-size"><?=esc($pd['size'])?>W</div>
            <div class="p-count">Qty: <?=$pd['count']?></div>
        </div>
        <?php endforeach; ?>
        <div class="sidebar-hint">
            1. Click <b>Place</b><br>
            2. Click on roof = first panel<br>
            3. Keep clicking = adds to row<br>
            4. Click <b>Pan</b> to move map<br>
            5. Select row to rotate/delete
        </div>
    </div>
    <div class="map-wrap" id="mapWrap">
        <div id="map"></div>
        <div class="panels-overlay" id="ov"></div>
    </div>
</div>

<script>
var PANELS=<?=json_encode($panelData)?>,TOTAL=<?=$totalCount?>;
var LAT=<?=$lat?:-37.8136?>,LNG=<?=$lng?:144.9631?>;
var SAVE_URL='<?=site_url('customer-satisfaction/save-panel-layout')?>';
var BACK_URL='<?=site_url('customer-satisfaction/'.esc($encId))?>';
var LEAD_ID=<?=$leadId?>;

var map,rows=[],selRow=null,activeRow=null,selIdx=0;
var BZ=21,BW=16,BH=10,GAP=1;
var placeMode=false;

function ps(){
    var s=Math.pow(2,map.getZoom()-BZ);
    var o=document.getElementById('orient').value;
    return o==='P'
        ?{w:Math.max(4,Math.round(BH*s)),h:Math.max(6,Math.round(BW*s))}
        :{w:Math.max(6,Math.round(BW*s)),h:Math.max(4,Math.round(BH*s))};
}
function gp(){return Math.max(1,Math.round(GAP*Math.pow(2,map.getZoom()-BZ)));}

function initMap(){
    map=new google.maps.Map(document.getElementById('map'),{
        center:{lat:LAT,lng:LNG},zoom:BZ,mapTypeId:'satellite',
        tilt:0,disableDefaultUI:false,zoomControl:true,
        mapTypeControl:false,streetViewControl:false,fullscreenControl:false,
        gestureHandling:'greedy'
    });
    map.addListener('zoom_changed',function(){rows.forEach(renderRow);});
}

// ── Row = a horizontal strip of panels that rotate together ──

function createRow(x,y){
    var sz=ps();
    var el=document.createElement('div');
    el.className='rg';
    el.style.left=Math.round(x)+'px';
    el.style.top=Math.round(y)+'px';
    el.style.transform='rotate(0deg)';

    el.innerHTML='<div class="rc">'
        +'<span class="angle-lbl" title="Rotation angle">0\u00b0</span>'
        +'<button class="rb rb-dup" title="Duplicate row"><i class="fa-solid fa-clone"></i></button>'
        +'<button class="rb rb-rem" title="Remove last panel"><i class="fa-solid fa-minus"></i></button>'
        +'<button class="rb rb-del" title="Delete row"><i class="fa-solid fa-trash-can"></i></button>'
        +'</div>'
        +'<div class="rot-handle" title="Drag to rotate"><i class="fa-solid fa-rotate-right"></i></div>'
        +'<div class="rcount"></div>';

    var row={el:el,rot:0,count:1,pIdx:selIdx};
    renderRow(row);
    rows.push(row);

    // Select on click
    el.addEventListener('mousedown',function(e){if(!e.target.closest('.rb'))selectRow(row);});
    el.addEventListener('touchstart',function(e){if(!e.target.closest('.rb'))selectRow(row);},{passive:true});
    makeDrag(el);

    // Free-angle rotate via drag handle
    var rh=el.querySelector('.rot-handle');
    function startRot(e){
        e.preventDefault();e.stopPropagation();
        var rect=el.getBoundingClientRect();
        var cx=rect.left+rect.width/2, cy=rect.top+rect.height/2;
        function onMv(e){
            var t=e.touches?e.touches[0]:e;
            var angle=Math.atan2(t.clientY-cy,t.clientX-cx)*180/Math.PI+90;
            angle=Math.round(angle);
            if(angle<0)angle+=360;
            row.rot=angle%360;
            el.style.transform='rotate('+row.rot+'deg)';
            var lbl=el.querySelector('.angle-lbl');
            if(lbl) lbl.textContent=row.rot+'\u00b0';
        }
        function onUp(){
            document.removeEventListener('mousemove',onMv);
            document.removeEventListener('mouseup',onUp);
            document.removeEventListener('touchmove',onMv);
            document.removeEventListener('touchend',onUp);
        }
        document.addEventListener('mousemove',onMv);
        document.addEventListener('mouseup',onUp);
        document.addEventListener('touchmove',onMv,{passive:false});
        document.addEventListener('touchend',onUp);
    }
    rh.addEventListener('mousedown',startRot);
    rh.addEventListener('touchstart',startRot,{passive:false});

    // Duplicate
    el.querySelector('.rb-dup').addEventListener('click',function(e){
        e.stopPropagation();
        var nr=createRow(parseInt(el.style.left)+10,parseInt(el.style.top)+(ps().h+gp())+10);
        nr.count=row.count;nr.rot=row.rot;nr.el.style.transform='rotate('+nr.rot+'deg)';
        renderRow(nr);
    });
    // Remove last panel from row
    el.querySelector('.rb-rem').addEventListener('click',function(e){
        e.stopPropagation();
        if(row.count<=1) return;
        row.count--;
        renderRow(row);
        updCnt();
    });
    // Delete entire row
    el.querySelector('.rb-del').addEventListener('click',function(e){
        e.stopPropagation();
        removeRow(row);
    });

    document.getElementById('ov').appendChild(el);
    selectRow(row);
    activeRow=row; // this is the row that gets more panels on next clicks
    updCnt();
    return row;
}

function renderRow(row){
    var el=row.el,sz=ps(),g=gp();
    // Remove old panel cells
    el.querySelectorAll('.pc').forEach(function(n){n.remove();});

    var totalW=row.count*sz.w+(row.count-1)*g;
    for(var i=0;i<row.count;i++){
        var d=document.createElement('div');
        d.className='pc';
        d.style.left=(i*(sz.w+g))+'px';
        d.style.top='0px';
        d.style.width=sz.w+'px';
        d.style.height=sz.h+'px';
        el.appendChild(d);
    }
    el.style.width=totalW+'px';
    el.style.height=sz.h+'px';

    // Update count badge
    var badge=el.querySelector('.rcount');
    if(badge) badge.textContent=row.count+' panel'+(row.count>1?'s':'');
}

function selectRow(row){
    if(selRow)selRow.el.classList.remove('sel');
    selRow=row;row.el.classList.add('sel');
    activeRow=row;
}

function removeRow(row){
    row.el.remove();
    rows=rows.filter(function(r){return r!==row;});
    if(selRow===row)selRow=null;
    if(activeRow===row)activeRow=null;
    updCnt();
}

function updCnt(){
    var t=0;rows.forEach(function(r){t+=r.count;});
    document.getElementById('cnt').textContent=t;
}

function makeDrag(el){
    var sx,sy,ox,oy;
    function dn(e){if(e.target.closest('.rb'))return;e.preventDefault();e.stopPropagation();var t=e.touches?e.touches[0]:e;sx=t.clientX;sy=t.clientY;ox=parseInt(el.style.left);oy=parseInt(el.style.top);document.addEventListener('mousemove',mv);document.addEventListener('mouseup',up);document.addEventListener('touchmove',mv,{passive:false});document.addEventListener('touchend',up);}
    function mv(e){e.preventDefault();var t=e.touches?e.touches[0]:e;el.style.left=(ox+t.clientX-sx)+'px';el.style.top=(oy+t.clientY-sy)+'px';}
    function up(){document.removeEventListener('mousemove',mv);document.removeEventListener('mouseup',up);document.removeEventListener('touchmove',mv);document.removeEventListener('touchend',up);}
    el.addEventListener('mousedown',dn);el.addEventListener('touchstart',dn,{passive:false});
}

// ── Mode toggle ──
var ov=document.getElementById('ov');
function setMode(place){
    placeMode=place;
    ov.style.pointerEvents=place?'auto':'none';
    document.getElementById('btnPlace').classList.toggle('am',place);
    document.getElementById('btnPan').classList.toggle('am',!place);
    if(place){map.setOptions({draggable:false,scrollwheel:false});ov.style.cursor='crosshair';}
    else{map.setOptions({draggable:true,scrollwheel:true});ov.style.cursor='';}
}
document.getElementById('btnPan').addEventListener('click',function(){setMode(false);});
document.getElementById('btnPlace').addEventListener('click',function(){setMode(true);activeRow=null;}); // reset activeRow so next click starts a new row

// ── Click overlay in place mode ──
ov.addEventListener('click',function(e){
    if(!placeMode||e.target!==ov)return;
    var r=ov.getBoundingClientRect();
    var x=e.clientX-r.left,y=e.clientY-r.top;
    var sz=ps();

    if(!activeRow){
        // First click: create a new row with 1 panel
        createRow(x-sz.w/2,y-sz.h/2);
    }else{
        // Subsequent clicks: add panel to the active row
        activeRow.count++;
        renderRow(activeRow);
        updCnt();
    }
});

// Sidebar selection
document.querySelectorAll('.panel-card').forEach(function(c){
    c.addEventListener('click',function(){
        selIdx=parseInt(this.dataset.idx);
        document.querySelectorAll('.panel-card').forEach(function(x){x.classList.remove('selected');});
        this.classList.add('selected');
    });
});

// Undo
document.getElementById('btnUndo').addEventListener('click',function(){if(!rows.length)return;removeRow(rows[rows.length-1]);});
// Clear
document.getElementById('btnClear').addEventListener('click',function(){if(!rows.length)return;if(!confirm('Remove all?'))return;rows.slice().forEach(removeRow);});

// Save
document.getElementById('btnSave').addEventListener('click',function(){
    var btn=this;btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    document.querySelectorAll('.rc,.rcount,.rot-handle').forEach(function(el){el.style.display='none';});
    document.querySelectorAll('.rg').forEach(function(el){el.classList.remove('sel');});
    html2canvas(document.getElementById('mapWrap'),{useCORS:true,allowTaint:true,scale:2,logging:false,backgroundColor:null}).then(function(canvas){
        document.querySelectorAll('.rc,.rcount,.rot-handle').forEach(function(el){el.style.display='';});
        fetch(SAVE_URL,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'lead_id='+LEAD_ID+'&image='+encodeURIComponent(canvas.toDataURL('image/png'))})
        .then(function(r){return r.json();}).then(function(res){
            if(res.error==='No')window.location.href=BACK_URL;
            else{alert(res.message||'Failed');btn.disabled=false;btn.innerHTML='<i class="fa-solid fa-check me-1"></i>Save';}
        }).catch(function(){alert('Network error');btn.disabled=false;btn.innerHTML='<i class="fa-solid fa-check me-1"></i>Save';});
    }).catch(function(){document.querySelectorAll('.rc,.rcount').forEach(function(el){el.style.display='';});alert('Screenshot failed');btn.disabled=false;btn.innerHTML='<i class="fa-solid fa-check me-1"></i>Save';});
});
</script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?=defined('GOOGLE_MAPS_API_KEY')?GOOGLE_MAPS_API_KEY:''?>&callback=initMap" async defer></script>
</body>
</html>
