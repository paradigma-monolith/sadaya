import{q as fe,Y as he,T as ve,y as ye,j as K,u as Z,v as te}from"./vendor-maplibre-B5sYaodf.js";import{a as xe}from"./HybridNavbar-Ce4s6djK.js";import{b as we,p as se}from"./GeospatialDeck-BGZ_zQbi.js";import{o as $e,w as g,f as Ne,i as Ce,j as Fe,n as Le,K as Me,Y as Se,y as _e,r as q,s as ze}from"./vendor-ui-Pg2aVmf2.js";import"./inertia-Cne66TAa.js";import"./vendor-icons-CSyyThyu.js";import"./useTheme-D9RBw-va.js";import"./_plugin-vue_export-helper-DlAUqK2U.js";const je={__name:"BaseMap",props:{markers:{type:Array,default:()=>[]},flights:{type:Array,default:()=>[]},selectedFlightHex:{type:String,default:""},vessels:{type:Array,default:()=>[]},selectedVesselMmsi:{type:String,default:""},showFlights:{type:Boolean,default:!0},showVessels:{type:Boolean,default:!0},showRangeRings:{type:Boolean,default:!0},showHeadingVectors:{type:Boolean,default:!0},initialCenter:{type:Array,default:()=>[106.8272,-6.1751]},initialZoom:{type:Number,default:3.5},initialPitch:{type:Number,default:35},initialBearing:{type:Number,default:0},height:{type:String,default:"540px"},styleType:{type:String,default:"osm"}},emits:["selectMarker","selectFlight","selectVessel","mapMove","mapLoaded"],setup(Y,{expose:ae,emit:re}){const{isCollapsed:oe,isOpen:ie}=xe(),a=Y,f=re,y=q(null),r=ze(null),h=q("osm"),B=q(null);let T=[],P=[],E=[],x=null,w=null,m=null;const u=e=>String(e??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#39;"),v=(e,t,o,i={})=>({version:8,sources:{"raster-tiles":{type:"raster",tiles:e.map(s=>t.replace("{s}",s)),tileSize:256,attribution:o}},layers:[{id:"raster-tiles-layer",type:"raster",source:"raster-tiles",minzoom:0,maxzoom:20,paint:i}]}),C={osm:v(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),osmde:v(["a","b","c"],"https://{s}.tile.openstreetmap.de/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),hot:v(["a","b","c"],"https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),light:v(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),dark:v(["a","b","c"],"https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors"),voyager:v(["a","b","c"],"https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png","&copy; OpenStreetMap contributors")},F=()=>typeof document>"u"?!1:document.documentElement.classList.contains("dark"),W=e=>e==="auto"?F()?C.dark:C.osm:C[e]||C.osm,G=()=>{T.forEach(e=>e.remove()),T=[]},U=()=>{P.forEach(e=>e.remove()),P=[]},L=()=>{r.value&&(U(),a.showFlights&&(a.flights||[]).forEach(e=>{const t=Number(e?.lat),o=Number(e?.lng);if(!Number.isFinite(t)||!Number.isFinite(o))return;const i=!!(a.selectedFlightHex&&e.hex===a.selectedFlightHex),s=e.phase==="approach"||e.phase==="ground",c=Number.isFinite(Number(e.track_deg))?Number(e.track_deg):0,l=i?"#99CC33":s?"#f59e0b":"#0ea5e9",p=i?"#003B36":"#ffffff",n=document.createElement("div");n.className="maplibre-flight-marker",n.style.cursor="pointer",n.style.zIndex=i?"30":"22";const k=u(e.callsign||e.hex||"FLT"),d=u(e.aircraft_desc||e.aircraft_type||"Pesawat"),b=u(e.registration||"-"),V=u(e.airline||"Maskapai"),O=u(e.phase_label||"Lintas Udara"),j=u(e.nearest_airport_code||"BDO"),I=e.on_ground?"Di Darat":`${Number(e.altitude_ft||0).toLocaleString("id-ID")} ft`,H=`${Number(e.ground_speed_kmh||0).toLocaleString("id-ID")} km/j`;n.innerHTML=`
      <div style="display: flex; flex-direction: column; align-items: center; transform: translateY(-2px);">
        <div style="width: 26px; height: 26px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; background: ${i?"rgba(0, 88, 81, 0.92)":"rgba(15, 23, 42, 0.72)"}; border: ${i?"2px solid #99CC33":"1.5px solid rgba(255,255,255,0.85)"}; box-shadow: 0 2px 8px rgba(0,0,0,0.35);">
          <svg viewBox="0 0 24 24" width="15" height="15" style="transform: rotate(${c}deg); transition: transform 0.3s ease;">
            <path d="M21 16v-2l-8-5V3.5A1.5 1.5 0 0 0 11.5 2 1.5 1.5 0 0 0 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z" fill="${l}" stroke="${p}" stroke-width="0.6" />
          </svg>
        </div>
        <span style="margin-top: 2px; padding: 0 4px; border-radius: 4px; background: ${i?"#005851":"rgba(15, 23, 42, 0.84)"}; color: ${i?"#d9f99d":"#f8fafc"}; border: 1px solid ${i?"#99CC33":"rgba(255,255,255,0.22)"}; font-family: ui-monospace, monospace; font-size: 9px; font-weight: 700; line-height: 1.35; white-space: nowrap;">
          ${k}
        </span>
      </div>
    `;const z=new K({offset:16,closeButton:!0,closeOnClick:!0,maxWidth:"225px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${k}</span>
            <span>${V}</span>
          </div>
          <span class="bkk-popup-status">${O}</span>
        </div>
        <div class="bkk-popup-rows">
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Registrasi</span>
            <span class="bkk-popup-val">${b}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Tipe</span>
            <span class="bkk-popup-val">${d}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Ketinggian / Kec</span>
            <span class="bkk-popup-val">${I} &bull; ${H}</span>
          </div>
          <div class="bkk-popup-addr">
            Terdekat: ${e.nearest_distance_km??0} km dari ${j} (${c}&deg;)
          </div>
        </div>
      </div>
    `),R=new Z({element:n}).setLngLat([o,t]).setPopup(z).addTo(r.value);n.addEventListener("click",()=>{f("selectFlight",e)}),P.push(R)}))},J=()=>{E.forEach(e=>e.remove()),E=[]},M=()=>{r.value&&(J(),a.showVessels&&(a.vessels||[]).forEach(e=>{const t=Number(e?.lat),o=Number(e?.lng);if(!Number.isFinite(t)||!Number.isFinite(o))return;const i=!!(a.selectedVesselMmsi&&e.mmsi===a.selectedVesselMmsi),s=e.source_type==="tangkap_mdh",c=!!e.in_west_java_corridor,l=String(e.risk_level||"hijau").toLowerCase(),p=Number.isFinite(Number(e.course_deg))?Number(e.course_deg):0;let n="#6366f1";i?n="#99CC33":s?n=l==="merah"?"#ef4444":l==="kuning"?"#f59e0b":"#10b981":c&&(n="#14b8a6");const k=i?"#003B36":"#ffffff",d=document.createElement("div");d.className="maplibre-vessel-marker",d.style.cursor="pointer",d.style.zIndex=i?"29":"21";const b=u(e.name||`Kapal ${e.mmsi}`),V=u(s?e.registration_no||e.mmsi:e.mmsi||"-"),O=u(e.imo||"-"),j=u(s?`MDH ${(e.risk_level||"hijau").toUpperCase()}`:e.vessel_type||"Kapal AIS"),I=u(e.destination||"-"),H=u(e.origin||"-"),z=u(e.nearest_port_code||"PTB"),R=`${Number(e.speed_kts||0).toFixed(1)} kts`,ke=s?`<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="${n}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="2.5"/><path d="M12 7.5V21"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/></svg>`:`<svg viewBox="0 0 24 24" width="13" height="13" style="transform: rotate(${p}deg); transition: transform 0.3s ease;"><path d="M12 2L19 20L12 16.5L5 20L12 2Z" fill="${n}" stroke="${k}" stroke-width="1" /></svg>`,ee=i?"#99CC33":s?n:"rgba(94, 234, 212, 0.85)";d.innerHTML=`
      <div style="display: flex; flex-direction: column; align-items: center; transform: translateY(-2px);">
        <div style="width: 24px; height: 24px; border-radius: ${s?"9999px":"6px"}; display: flex; align-items: center; justify-content: center; background: ${i?"#005851":"rgba(15, 23, 42, 0.82)"}; border: ${i?"2px solid #99CC33":`1.5px solid ${ee}`}; box-shadow: 0 2px 8px rgba(0,0,0,0.35);">
          ${ke}
        </div>
        <span style="margin-top: 2px; padding: 0 4px; border-radius: 4px; background: ${i?"#005851":"rgba(15, 23, 42, 0.86)"}; color: ${i?"#d9f99d":s?"#fde68a":"#99f6e4"}; border: 1px solid ${ee}; font-family: ui-monospace, monospace; font-size: 8.5px; font-weight: 700; line-height: 1.35; white-space: nowrap; max-width: 96px; overflow: hidden; text-overflow: ellipsis;">
          ${b}
        </span>
      </div>
    `;const be=s?`
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Asal Pelayaran</span>
            <span class="bkk-popup-val">${H}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Muatan / ABK</span>
            <span class="bkk-popup-val">${Number(e.gross_tonnage||0).toLocaleString("id-ID")} GT &bull; ${Number(e.crew_count||0)} ABK</span>
          </div>
          <div class="bkk-popup-addr">
            Sandar: Pel. ${z} (${u(e.arrival_date||"-")})
          </div>
        `:`
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">IMO / Kec</span>
            <span class="bkk-popup-val">${O} &bull; ${R}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Tujuan</span>
            <span class="bkk-popup-val">${I}</span>
          </div>
          <div class="bkk-popup-addr">
            Terdekat: ${e.nearest_distance_km??0} km ke Pel. ${z} (${p}&deg;)
          </div>
        `,me=new K({offset:16,closeButton:!0,closeOnClick:!0,maxWidth:"235px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${V}</span>
            <span>${b}</span>
          </div>
          <span class="bkk-popup-status">${j}</span>
        </div>
        <div class="bkk-popup-rows">
          ${be}
        </div>
      </div>
    `),ge=new Z({element:d}).setLngLat([o,t]).setPopup(me).addTo(r.value);d.addEventListener("click",()=>{f("selectVessel",e)}),E.push(ge)}))},$=()=>{r.value&&(G(),a.markers.forEach(e=>{if(!e.coordinates||e.coordinates.length<2)return;const t=document.createElement("div");t.className="maplibre-custom-marker",t.style.width="38px",t.style.height="38px",t.style.cursor="pointer",t.style.zIndex="15",t.setAttribute("data-node-id",e.id);const o=!!(e.is_hq||e.no===1||e.id==="jkt-01"),i=B.value?B.value===e.id:o,s=e.flag||e.short_code||e.shortCode||"📍",c=o?"#00A99D":"#99CC33";t.innerHTML=`
      <div class="bkk-radar-marker" style="position: relative; width: 46px; height: 46px; display: flex; align-items: center; justify-content: center;">
        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; opacity: 0.75; animation: maplibre-pulse-ping 1.8s cubic-bezier(0, 0, 0.2, 1) infinite; background-color: ${c};"></span>
        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; opacity: 0.5; animation: maplibre-pulse-ping 1.8s cubic-bezier(0, 0, 0.2, 1) 0.7s infinite; border: 1.5px solid ${c};"></span>
        <span style="position: absolute; width: 42px; height: 42px; border-radius: 9999px; border: 1.5px dashed ${i?"#99CC33":"rgba(0, 169, 157, 0.65)"}; animation: maplibre-radar-spin 6s linear infinite;"></span>
        <div style="position: relative; z-index: 10; display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 9999px; box-shadow: 0 0 14px ${c}, 0 4px 6px -1px rgba(0, 0, 0, 0.45); border: 2px solid ${o?"#99CC33":"#ffffff"}; background: ${o?"linear-gradient(135deg, #003B36, #00A99D)":"linear-gradient(135deg, #005851, #00A99D)"}; color: #ffffff; font-size: ${s.length>2?"9.5px":"11px"}; font-family: monospace; font-weight: 900; cursor: pointer; transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);">
          ${s}
        </div>
      </div>
    `;const l=new K({offset:18,closeButton:!0,closeOnClick:!0,maxWidth:"215px",className:"custom-maplibre-popup"}).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${s}</span>
            <span>${e.short_name||e.name}</span>
          </div>
          <span class="bkk-popup-status">
            ${e.status||"ONLINE"}
          </span>
        </div>
        <div class="bkk-popup-rows">
          ${Array.isArray(e.popupRows)&&e.popupRows.length?e.popupRows.map(n=>`
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">${n.label}</span>
            <span class="bkk-popup-val" ${n.color?`style="color: ${n.color};"`:""}>${n.value}</span>
          </div>`).join(""):`
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Peran: <strong class="bkk-popup-strong">${e.type||"Wilker"}</strong></span>
            <span class="bkk-popup-ping">${e.ping||"4ms"}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Throughput:</span>
            <span class="bkk-popup-val">${e.connections?Number(e.connections).toLocaleString():"1420"} req/s</span>
          </div>`}
          <div class="bkk-popup-addr">
            📍 ${e.address||e.location||""}
          </div>
        </div>
      </div>
    `),p=new Z({element:t}).setLngLat(e.coordinates).setPopup(l).addTo(r.value);t.addEventListener("click",()=>{B.value=e.id,f("selectMarker",e)}),T.push(p)}))},S=e=>{const t=e||r.value;if(!t||!t.isStyleLoaded())return;const o=[];a.showRangeRings&&((a.markers||[]).filter(s=>!s.is_hq&&s.no!==1&&Number.isFinite(Number(s.lat))&&Number.isFinite(Number(s.lng))).forEach(s=>{[25,50].forEach(c=>{o.push({type:"Feature",properties:{radius:c,code:s.shortCode||s.code||""},geometry:{type:"Polygon",coordinates:[we(Number(s.lat),Number(s.lng),c,48)]}})})}),o.push({type:"Feature",properties:{kind:"airspace_box"},geometry:{type:"LineString",coordinates:[[106.35,-7.85],[108.95,-7.85],[108.95,-5.9],[106.35,-5.9],[106.35,-7.85]]}}));const i={type:"FeatureCollection",features:o};if(t.getSource("bkk-surveillance-zones")){t.getSource("bkk-surveillance-zones").setData(i);return}t.addSource("bkk-surveillance-zones",{type:"geojson",data:i}),t.addLayer({id:"bkk-surveillance-zones-fill",type:"fill",source:"bkk-surveillance-zones",filter:["==",["geometry-type"],"Polygon"],paint:{"fill-color":"#00A99D","fill-opacity":.04}}),t.addLayer({id:"bkk-surveillance-zones-line",type:"line",source:"bkk-surveillance-zones",paint:{"line-color":h.value==="dark"?"#5eead4":"#00A99D","line-width":1.2,"line-dasharray":[3,3],"line-opacity":.55}})},N=e=>{const t=e||r.value;if(!t||!t.isStyleLoaded())return;const o=[],i=[];a.showHeadingVectors&&(a.showFlights&&(a.flights||[]).forEach(l=>{const p=Number(l?.lat),n=Number(l?.lng),k=Number(l?.ground_speed_kmh||0);if(!Number.isFinite(p)||!Number.isFinite(n)||l?.on_ground||k<=40)return;const d=Math.max(4,Math.min(80,k/12)),b=se(p,n,Number(l.track_deg||0),d);o.push({type:"Feature",geometry:{type:"LineString",coordinates:[[n,p],b]}})}),a.showVessels&&(a.vessels||[]).forEach(l=>{const p=Number(l?.lat),n=Number(l?.lng),k=Number(l?.speed_kmh||0);if(!Number.isFinite(p)||!Number.isFinite(n)||l?.source_type==="tangkap_mdh"||k<=1)return;const d=Math.max(3,Math.min(25,k/12*2)),b=se(p,n,Number(l.course_deg||0),d);i.push({type:"Feature",geometry:{type:"LineString",coordinates:[[n,p],b]}})}));const s={type:"FeatureCollection",features:o},c={type:"FeatureCollection",features:i};t.getSource("bkk-air-vectors")?t.getSource("bkk-air-vectors").setData(s):(t.addSource("bkk-air-vectors",{type:"geojson",data:s}),t.addLayer({id:"bkk-air-vectors-layer",type:"line",source:"bkk-air-vectors",paint:{"line-color":"#38bdf8","line-width":2,"line-dasharray":[2,2],"line-opacity":.85}})),t.getSource("bkk-sea-vectors")?t.getSource("bkk-sea-vectors").setData(c):(t.addSource("bkk-sea-vectors",{type:"geojson",data:c}),t.addLayer({id:"bkk-sea-vectors-layer",type:"line",source:"bkk-sea-vectors",paint:{"line-color":"#2dd4bf","line-width":2,"line-dasharray":[2,1.5],"line-opacity":.85}}))},ne=(e="all")=>{if(!r.value)return;const t=new te;let o=0;const i=(s,c)=>{const l=Number(s),p=Number(c);Number.isFinite(l)&&Number.isFinite(p)&&(t.extend([l,p]),o+=1)};(e==="all"||e==="flights")&&(a.flights||[]).forEach(s=>i(s.lng,s.lat)),(e==="all"||e==="vessels")&&(a.vessels||[]).forEach(s=>i(s.lng,s.lat)),(e==="all"||o===0)&&(a.markers||[]).forEach(s=>{Array.isArray(s.coordinates)&&s.coordinates.length>=2&&i(s.coordinates[0],s.coordinates[1])}),o>0&&!t.isEmpty()&&r.value.fitBounds(t,{padding:{top:60,bottom:75,left:65,right:65},maxZoom:10.5,pitch:25,bearing:0,duration:850})},le=()=>{r.value&&r.value.resize()},_=e=>{const t=e||r.value;if(!t||!a.markers||a.markers.length<2)return;const o=a.markers.find(s=>s.is_hq||s.no===1)||a.markers[0];if(!o||!o.coordinates)return;const i=a.markers.filter(s=>s.id!==o.id&&s.coordinates&&s.coordinates.length>=2).map(s=>({type:"Feature",geometry:{type:"LineString",coordinates:[o.coordinates,s.coordinates]}}));if(t.getSource("bkk-wilker-links"))t.getSource("bkk-wilker-links").setData({type:"FeatureCollection",features:i});else{t.addSource("bkk-wilker-links",{type:"geojson",data:{type:"FeatureCollection",features:i}});const s=h.value==="dark";t.getLayer("bkk-wilker-links-glow")||t.addLayer({id:"bkk-wilker-links-glow",type:"line",source:"bkk-wilker-links",paint:{"line-color":s?"#2e6000":"#99CC33","line-width":6,"line-opacity":s?.55:.45,"line-blur":2}}),t.getLayer("bkk-wilker-links-layer")||t.addLayer({id:"bkk-wilker-links-layer",type:"line",source:"bkk-wilker-links",paint:{"line-color":s?"#003b36":"#00A99D","line-width":2.2,"line-dasharray":[3,2],"line-opacity":.95}})}},pe=()=>{if(!y.value)return;r.value&&(r.value.remove(),r.value=null);const e=W(a.styleType);h.value=a.styleType==="auto"?F()?"dark":"light":a.styleType;const t=new fe({container:y.value,style:e,center:a.initialCenter,zoom:a.initialZoom,pitch:a.initialPitch,bearing:a.initialBearing,attributionControl:!1});t.addControl(new he({visualizePitch:!0}),"top-right"),t.addControl(new ve,"top-right"),t.addControl(new ye({unit:"metric"}),"bottom-left"),t.on("load",()=>{r.value=t,S(t),_(t),N(t),$(),L(),M();const o=t.getCenter();f("mapMove",{lng:Number(o.lng.toFixed(4)),lat:Number(o.lat.toFixed(4)),zoom:Number(t.getZoom().toFixed(2)),pitch:Number(t.getPitch().toFixed(0)),bearing:Number(t.getBearing().toFixed(0))}),f("mapLoaded",t)}),t.on("move",()=>{const o=t.getCenter();f("mapMove",{lng:Number(o.lng.toFixed(4)),lat:Number(o.lat.toFixed(4)),zoom:Number(t.getZoom().toFixed(2)),pitch:Number(t.getPitch().toFixed(0)),bearing:Number(t.getBearing().toFixed(0))})}),r.value=t,$(),L(),M()},Q=(e,t=12,o=45,i=0)=>{r.value&&r.value.flyTo({center:e,zoom:t,pitch:o,bearing:i,essential:!0,speed:1.2,curve:1.4})},D=e=>{if(!r.value)return;h.value=e==="auto"?F()?"dark":"light":e;const t=W(e);r.value.setStyle(t),r.value.once("style.load",()=>{S(r.value),_(r.value),N(r.value),$(),L(),M()})},X=(e={top:45,bottom:75,left:50,right:75})=>{if(!r.value||!a.markers||a.markers.length===0)return;const t=new te;a.markers.forEach(o=>{o.coordinates&&o.coordinates.length>=2&&t.extend(o.coordinates)}),t.isEmpty()||r.value.fitBounds(t,{padding:e,maxZoom:10.5,pitch:25,bearing:0,duration:900})},ce=()=>{a.markers&&a.markers.length>0?X({top:45,bottom:75,left:50,right:75}):Q(a.initialCenter,a.initialZoom,a.initialPitch,a.initialBearing)},ue=()=>{if(!r.value)return;const t=r.value.getPitch()>20?0:60;r.value.easeTo({pitch:t,duration:600})};let A=!1;const de=()=>r.value?A?(m&&clearInterval(m),m=null,A=!1,!1):(A=!0,m=setInterval(()=>{if(!r.value)return;const e=r.value.getBearing();r.value.setBearing((e+1)%360)},50),!0):!1;return $e(()=>{pe(),typeof ResizeObserver<"u"&&y.value&&(x=new ResizeObserver(()=>{r.value&&r.value.resize()}),x.observe(y.value)),typeof MutationObserver<"u"&&typeof document<"u"&&(w=new MutationObserver(e=>{for(const t of e)if(t.attributeName==="class"&&a.styleType==="auto"){(F()?"dark":"light")!==h.value&&D("auto");break}}),w.observe(document.documentElement,{attributes:!0}))}),g(()=>a.markers,()=>{$(),_(r.value),S(r.value)},{deep:!0}),g(()=>[a.flights,a.selectedFlightHex,a.showFlights],()=>{L(),N(r.value)},{deep:!0}),g(()=>[a.vessels,a.selectedVesselMmsi,a.showVessels],()=>{M(),N(r.value)},{deep:!0}),g(()=>a.showRangeRings,()=>{S(r.value)}),g(()=>a.showHeadingVectors,()=>{N(r.value)}),g(()=>a.styleType,e=>{D(e)}),g([oe,ie],()=>{[50,120,200,280,350].forEach(e=>{setTimeout(()=>{r.value&&r.value.resize()},e)})}),Ne(()=>{m&&(clearInterval(m),m=null),x&&(x.disconnect(),x=null),w&&(w.disconnect(),w=null),G(),U(),J(),r.value&&(r.value.remove(),r.value=null)}),ae({getMapInstance:()=>r.value,flyTo:Q,setStyle:D,resetView:ce,fitAllMarkers:X,fitTrafficBounds:ne,resizeMap:le,toggle3DPitch:ue,toggleOrbit:de,renderMarkers:$,renderNetworkLines:_}),(e,t)=>(Ce(),Fe("div",{class:_e(["relative w-full h-full overflow-hidden bg-slate-100 dark:bg-[#0b151a]",{"bkk-map-dark-canvas":h.value==="dark"}])},[Le("div",{ref_key:"mapContainer",ref:y,style:Me({height:Y.height,width:"100%"}),class:"w-full h-full"},null,4),Se(e.$slots,"overlay")],2))}};export{je as default};
