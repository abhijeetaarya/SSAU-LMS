<!-- Panel Layout Designer Modal -->
<div class="modal fade" id="panelDesignerModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
<div class="modal-dialog modal-fullscreen">
<div class="modal-content" style="background:#1e293b">

<div class="modal-body p-0 d-flex flex-column" style="height:100vh">
    <!-- Toolbar -->
    <div style="background:#0d3b66;padding:7px 12px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;flex-shrink:0;z-index:20">
        <button type="button" class="btn btn-outline-light btn-sm" data-bs-dismiss="modal" style="font-size:.7rem;padding:4px 10px;border-radius:6px;font-weight:600"><i class="fa-solid fa-arrow-left me-1"></i>Close</button>
        <div style="width:1px;height:22px;background:rgba(255,255,255,.15);margin:0 3px"></div>
        <button type="button" class="btn btn-outline-light btn-sm pld-am" id="pldBtnPan" style="font-size:.7rem;padding:4px 10px;border-radius:6px;font-weight:600"><i class="fa-solid fa-hand me-1"></i>Pan</button>
        <button type="button" class="btn btn-outline-light btn-sm" id="pldBtnPlace" style="font-size:.7rem;padding:4px 10px;border-radius:6px;font-weight:600"><i class="fa-solid fa-solar-panel me-1"></i>Place</button>
        <div style="width:1px;height:22px;background:rgba(255,255,255,.15);margin:0 3px"></div>
        <label style="font-size:.64rem;color:#94a3b8;margin:0">Orient:</label>
        <select id="pldOrient" style="font-size:.68rem;padding:2px 4px;border-radius:4px;border:1px solid #475569;background:#1e293b;color:#e2e8f0"><option value="L">Landscape</option><option value="P">Portrait</option></select>
        <div style="width:1px;height:22px;background:rgba(255,255,255,.15);margin:0 3px"></div>
        <button type="button" class="btn btn-outline-warning btn-sm" id="pldBtnUndo" style="font-size:.7rem;padding:4px 10px;border-radius:6px;font-weight:600"><i class="fa-solid fa-rotate-left"></i></button>
        <button type="button" class="btn btn-outline-danger btn-sm" id="pldBtnClear" style="font-size:.7rem;padding:4px 10px;border-radius:6px;font-weight:600"><i class="fa-solid fa-trash"></i></button>
        <div class="ms-auto d-flex align-items-center gap-2">
            <span style="font-size:.72rem;color:#f5a623;font-weight:700;white-space:nowrap"><i class="fa-solid fa-solar-panel me-1"></i><span id="pldCnt">0</span>/<span id="pldTotal">0</span></span>
            <button type="button" class="btn btn-success btn-sm" id="pldBtnSave" style="font-size:.7rem;padding:4px 10px;border-radius:6px;font-weight:600"><i class="fa-solid fa-check me-1"></i>Save</button>
        </div>
    </div>

    <!-- Main area -->
    <div style="flex:1;display:flex;min-height:0;position:relative">
        <!-- Sidebar -->
        <div id="pldSidebar" style="width:150px;background:#0f172a;padding:8px;overflow-y:auto;flex-shrink:0;border-right:1px solid #1e293b;z-index:15">
            <div style="font-size:.66rem;text-transform:uppercase;letter-spacing:.05em;color:#64748b;font-weight:700;margin-bottom:6px"><i class="fa-solid fa-solar-panel me-1"></i>Panels</div>
            <div id="pldPanelCards"></div>
            <div style="font-size:.56rem;color:#475569;margin-top:6px;line-height:1.35">Click <b>Place</b>, then click roof to add panels. Keep clicking to extend row.</div>
        </div>
        <!-- Map -->
        <div style="flex:1;position:relative;min-height:0" id="pldMapWrap">
            <div id="pldMap" style="width:100%;height:100%"></div>
            <div id="pldOv" style="position:absolute;top:0;left:0;right:0;bottom:0;pointer-events:none;z-index:10"></div>
        </div>
    </div>
</div>

</div>
</div>
</div>

<style>
    .pld-am{background:#f5a623!important;border-color:#f5a623!important;color:#000!important}
    .pld-rg{position:absolute;pointer-events:auto;cursor:move;user-select:none;touch-action:none}
    .pld-rg.pld-sel{z-index:5}
    .pld-pc{position:absolute;background:linear-gradient(135deg,#1a1a2e 0%,#16213e 50%,#0f3460 100%);border:1px solid #2a4a7f;overflow:hidden}
    .pld-pc::before{content:'';position:absolute;inset:1px;background:repeating-linear-gradient(0deg,transparent,transparent 3px,rgba(255,255,255,.08) 3px,rgba(255,255,255,.08) 4px),repeating-linear-gradient(90deg,transparent,transparent 3px,rgba(255,255,255,.08) 3px,rgba(255,255,255,.08) 4px)}
    .pld-rg .pld-rc{position:absolute;bottom:calc(100% + 12px);left:50%;transform:translateX(-50%);display:none;background:rgba(13,59,102,.95);border-radius:8px;padding:4px 6px;white-space:nowrap;gap:5px;z-index:20;backdrop-filter:blur(4px);box-shadow:0 3px 12px rgba(0,0,0,.5);align-items:center}
    .pld-rg.pld-sel .pld-rc{display:flex}
    .pld-rc .pld-rb{width:26px;height:26px;border:none;border-radius:5px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:11px;color:#fff;transition:transform .1s}
    .pld-rb:hover{transform:scale(1.15)}
    .pld-rb-del{background:#ef4444}.pld-rb-dup{background:#3b82f6}.pld-rb-rem{background:#8b5cf6}
    .pld-rg .pld-rh{position:absolute;top:-20px;right:-20px;width:18px;height:18px;border-radius:50%;background:#f59e0b;border:2px solid #fff;cursor:grab;display:none;z-index:21;box-shadow:0 2px 6px rgba(0,0,0,.4);align-items:center;justify-content:center;font-size:8px;color:#000}
    .pld-rg.pld-sel .pld-rh{display:flex}
    .pld-rc .pld-al{font-size:8px;color:#94a3b8;min-width:28px;text-align:center}
    .pld-rg .pld-cnt{position:absolute;top:calc(100% + 4px);left:50%;transform:translateX(-50%);display:none;font-size:8px;color:#f5a623;font-weight:700;background:rgba(0,0,0,.6);padding:1px 5px;border-radius:4px;white-space:nowrap}
    .pld-rg.pld-sel .pld-cnt{display:block}
    .pld-card{background:#1e293b;border:2px solid #334155;border-radius:6px;padding:6px;margin-bottom:5px;cursor:pointer;transition:all .15s;text-align:center}
    .pld-card:hover,.pld-card.pld-card-sel{border-color:#f5a623;background:#1a2744}
</style>

<script>
// Panel Layout Designer — self-contained module
window.PanelDesigner = (function(){
    var map=null,rows=[],selRow=null,activeRow=null,selIdx=0,placeMode=false;
    var BZ=21,BW=16,BH=10,GAP=1;
    var _leadId=0,_sid=0,_saveUrl='',_total=0,_eventsAttached=false;
    var _pendingOpts=null;

    function ps(){if(!map)return{w:BW,h:BH};var s=Math.pow(2,map.getZoom()-BZ);var o=document.getElementById('pldOrient').value;return o==='P'?{w:Math.max(4,Math.round(BH*s)),h:Math.max(6,Math.round(BW*s))}:{w:Math.max(6,Math.round(BW*s)),h:Math.max(4,Math.round(BH*s))};}
    function gp(){if(!map)return GAP;return Math.max(1,Math.round(GAP*Math.pow(2,map.getZoom()-BZ)));}

    function init(opts){
        _pendingOpts=opts;
        // Map will be created in _doInit after modal is fully visible
    }

    function _doInit(){
        var opts=_pendingOpts;
        if(!opts)return;
        _pendingOpts=null;

        _leadId=opts.leadId;_sid=opts.sid;_saveUrl=opts.saveUrl;_total=opts.totalPanels||0;
        document.getElementById('pldTotal').textContent=_total;

        // Build sidebar panel cards
        var cardsHtml='';
        (opts.panels||[]).forEach(function(p,i){
            cardsHtml+='<div class="pld-card'+(i===0?' pld-card-sel':'')+'" data-idx="'+i+'">'
                +'<div style="font-size:.66rem;font-weight:700;color:#e2e8f0">'+(p.brand||'')+'</div>'
                +'<div style="font-size:.58rem;color:#94a3b8">'+(p.model||'')+'</div>'
                +'<div style="font-size:.58rem;color:#f5a623;margin-top:1px">'+(p.size||'')+'W</div>'
                +'<div style="font-size:.56rem;color:#64748b;margin-top:1px">Qty: '+(p.count||0)+'</div>'
                +'</div>';
        });
        document.getElementById('pldPanelCards').innerHTML=cardsHtml||'<div style="font-size:.6rem;color:#64748b">No panels</div>';

        document.querySelectorAll('.pld-card').forEach(function(c){
            c.addEventListener('click',function(){selIdx=parseInt(this.dataset.idx);document.querySelectorAll('.pld-card').forEach(function(x){x.classList.remove('pld-card-sel');});this.classList.add('pld-card-sel');});
        });

        // Clear previous rows from overlay
        document.getElementById('pldOv').innerHTML='';
        rows=[];selRow=null;activeRow=null;placeMode=false;
        updCnt();

        // Always recreate map (modal DOM resets size on each open)
        var center={lat:opts.lat||(-37.8136),lng:opts.lng||(144.9631)};
        map=new google.maps.Map(document.getElementById('pldMap'),{
            center:center,zoom:BZ,mapTypeId:'satellite',
            tilt:0,disableDefaultUI:false,zoomControl:true,mapTypeControl:false,streetViewControl:false,fullscreenControl:false,gestureHandling:'greedy'
        });
        map.addListener('zoom_changed',function(){rows.forEach(renderRow);});

        // Reset mode buttons
        document.getElementById('pldBtnPan').classList.add('pld-am');
        document.getElementById('pldBtnPlace').classList.remove('pld-am');
        document.getElementById('pldOv').style.pointerEvents='none';
        document.getElementById('pldOv').style.cursor='';

        if(!_eventsAttached){
            setupEvents();
            _eventsAttached=true;
        }
    }

    // Listen for modal shown event to init map after DOM is visible
    document.getElementById('panelDesignerModal').addEventListener('shown.bs.modal',function(){
        _doInit();
    });

    function setupEvents(){
        var ov=document.getElementById('pldOv');
        document.getElementById('pldBtnPan').addEventListener('click',function(){setMode(false);});
        document.getElementById('pldBtnPlace').addEventListener('click',function(){setMode(true);activeRow=null;});

        ov.addEventListener('click',function(e){
            if(!placeMode||e.target!==ov)return;
            var r=ov.getBoundingClientRect(),sz=ps();
            if(!activeRow){createRow(e.clientX-r.left-sz.w/2,e.clientY-r.top-sz.h/2);}
            else{activeRow.count++;renderRow(activeRow);updCnt();}
        });

        document.getElementById('pldBtnUndo').addEventListener('click',function(){if(!rows.length)return;removeRow(rows[rows.length-1]);});
        document.getElementById('pldBtnClear').addEventListener('click',function(){if(!rows.length)return;if(!confirm('Remove all?'))return;rows.slice().forEach(removeRow);});
        document.getElementById('pldBtnSave').addEventListener('click',saveDesign);
    }

    function setMode(place){
        placeMode=place;
        var ov=document.getElementById('pldOv');
        ov.style.pointerEvents=place?'auto':'none';
        document.getElementById('pldBtnPlace').classList.toggle('pld-am',place);
        document.getElementById('pldBtnPan').classList.toggle('pld-am',!place);
        if(map){
            if(place){map.setOptions({draggable:false,scrollwheel:false});ov.style.cursor='crosshair';}
            else{map.setOptions({draggable:true,scrollwheel:true});ov.style.cursor='';}
        }
    }

    function createRow(x,y){
        var sz=ps(),el=document.createElement('div');
        el.className='pld-rg';el.style.left=Math.round(x)+'px';el.style.top=Math.round(y)+'px';el.style.transform='rotate(0deg)';
        el.innerHTML='<div class="pld-rc"><span class="pld-al">0\u00b0</span><button type="button" class="pld-rb pld-rb-dup" title="Duplicate"><i class="fa-solid fa-clone"></i></button><button type="button" class="pld-rb pld-rb-rem" title="Remove last"><i class="fa-solid fa-minus"></i></button><button type="button" class="pld-rb pld-rb-del" title="Delete"><i class="fa-solid fa-trash-can"></i></button></div><div class="pld-rh" title="Drag to rotate"><i class="fa-solid fa-rotate-right"></i></div><div class="pld-cnt"></div>';
        var row={el:el,rot:0,count:1};
        renderRow(row);rows.push(row);

        el.addEventListener('mousedown',function(e){if(!e.target.closest('.pld-rb')&&!e.target.closest('.pld-rh'))selectRow(row);});
        el.addEventListener('touchstart',function(e){if(!e.target.closest('.pld-rb')&&!e.target.closest('.pld-rh'))selectRow(row);},{passive:true});
        makeDrag(el);

        // Rotate handle
        var rh=el.querySelector('.pld-rh');
        function startRot(e){e.preventDefault();e.stopPropagation();var rect=el.getBoundingClientRect();var cx=rect.left+rect.width/2,cy=rect.top+rect.height/2;
            function mv(e){var t=e.touches?e.touches[0]:e;var a=Math.atan2(t.clientY-cy,t.clientX-cx)*180/Math.PI+90;a=Math.round(a);if(a<0)a+=360;row.rot=a%360;el.style.transform='rotate('+row.rot+'deg)';var lbl=el.querySelector('.pld-al');if(lbl)lbl.textContent=row.rot+'°';}
            function up(){document.removeEventListener('mousemove',mv);document.removeEventListener('mouseup',up);document.removeEventListener('touchmove',mv);document.removeEventListener('touchend',up);}
            document.addEventListener('mousemove',mv);document.addEventListener('mouseup',up);document.addEventListener('touchmove',mv,{passive:false});document.addEventListener('touchend',up);
        }
        rh.addEventListener('mousedown',startRot);rh.addEventListener('touchstart',startRot,{passive:false});

        el.querySelector('.pld-rb-dup').addEventListener('click',function(e){e.stopPropagation();var nr=createRow(parseInt(el.style.left)+10,parseInt(el.style.top)+ps().h+gp()+10);nr.count=row.count;nr.rot=row.rot;nr.el.style.transform='rotate('+nr.rot+'deg)';renderRow(nr);});
        el.querySelector('.pld-rb-rem').addEventListener('click',function(e){e.stopPropagation();if(row.count<=1)return;row.count--;renderRow(row);updCnt();});
        el.querySelector('.pld-rb-del').addEventListener('click',function(e){e.stopPropagation();removeRow(row);});

        document.getElementById('pldOv').appendChild(el);
        selectRow(row);activeRow=row;updCnt();
        return row;
    }

    function renderRow(row){
        var el=row.el,sz=ps(),g=gp();
        el.querySelectorAll('.pld-pc').forEach(function(n){n.remove();});
        for(var i=0;i<row.count;i++){var d=document.createElement('div');d.className='pld-pc';d.style.left=(i*(sz.w+g))+'px';d.style.top='0';d.style.width=sz.w+'px';d.style.height=sz.h+'px';el.appendChild(d);}
        el.style.width=(row.count*sz.w+(row.count-1)*g)+'px';el.style.height=sz.h+'px';
        var b=el.querySelector('.pld-cnt');if(b)b.textContent=row.count+' panel'+(row.count>1?'s':'');
    }

    function selectRow(row){if(selRow)selRow.el.classList.remove('pld-sel');selRow=row;row.el.classList.add('pld-sel');activeRow=row;}
    function removeRow(row){row.el.remove();rows=rows.filter(function(r){return r!==row;});if(selRow===row)selRow=null;if(activeRow===row)activeRow=null;updCnt();}
    function updCnt(){var t=0;rows.forEach(function(r){t+=r.count;});document.getElementById('pldCnt').textContent=t;}

    function makeDrag(el){
        var sx,sy,ox,oy;
        function dn(e){if(e.target.closest('.pld-rb')||e.target.closest('.pld-rh'))return;e.preventDefault();e.stopPropagation();var t=e.touches?e.touches[0]:e;sx=t.clientX;sy=t.clientY;ox=parseInt(el.style.left);oy=parseInt(el.style.top);document.addEventListener('mousemove',mv);document.addEventListener('mouseup',up);document.addEventListener('touchmove',mv,{passive:false});document.addEventListener('touchend',up);}
        function mv(e){e.preventDefault();var t=e.touches?e.touches[0]:e;el.style.left=(ox+t.clientX-sx)+'px';el.style.top=(oy+t.clientY-sy)+'px';}
        function up(){document.removeEventListener('mousemove',mv);document.removeEventListener('mouseup',up);document.removeEventListener('touchmove',mv);document.removeEventListener('touchend',up);}
        el.addEventListener('mousedown',dn);el.addEventListener('touchstart',dn,{passive:false});
    }

    function saveDesign(){
        var btn=document.getElementById('pldBtnSave');
        btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
        document.querySelectorAll('.pld-rc,.pld-cnt,.pld-rh').forEach(function(el){el.style.display='none';});
        document.querySelectorAll('.pld-rg').forEach(function(el){el.classList.remove('pld-sel');});

        html2canvas(document.getElementById('pldMapWrap'),{useCORS:true,allowTaint:true,scale:2,logging:false,backgroundColor:null}).then(function(canvas){
            document.querySelectorAll('.pld-rc,.pld-cnt,.pld-rh').forEach(function(el){el.style.display='';});
            var dataUrl=canvas.toDataURL('image/png');
            $.post(_saveUrl,{lead_id:_leadId,sid:_sid,image:dataUrl},function(res){
                if(res.error==='No'){
                    // Close modal
                    var modalEl=document.getElementById('panelDesignerModal');
                    var modalInst=bootstrap.Modal.getInstance(modalEl);
                    if(modalInst) modalInst.hide();

                    // Clear section cache and reload
                    if(window.SALES && window.SALES.cache) delete window.SALES.cache['system_specification'];
                    if(window.SALES && window.SALES.xhr) delete window.SALES.xhr['system_specification'];
                    if(typeof window.loadSection === 'function') window.loadSection('system_specification');
                } else {
                    alert(res.message||'Save failed.');
                }
                btn.disabled=false;btn.innerHTML='<i class="fa-solid fa-check me-1"></i>Save';
            },'json').fail(function(){alert('Network error.');btn.disabled=false;btn.innerHTML='<i class="fa-solid fa-check me-1"></i>Save';});
        }).catch(function(){
            document.querySelectorAll('.pld-rc,.pld-cnt,.pld-rh').forEach(function(el){el.style.display='';});
            alert('Screenshot failed.');btn.disabled=false;btn.innerHTML='<i class="fa-solid fa-check me-1"></i>Save';
        });
    }

    return {init:init};
})();
</script>
