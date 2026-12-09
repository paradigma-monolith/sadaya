import{g as oe}from"./vendor-realtime-BoAan7lz.js";var z={},Q,Bt;function ie(){return Bt||(Bt=1,Q=function(){return typeof Promise=="function"&&Promise.prototype&&Promise.prototype.then}),Q}var G={},D={},At;function _(){if(At)return D;At=1;let r;const o=[0,26,44,70,100,134,172,196,242,292,346,404,466,532,581,655,733,815,901,991,1085,1156,1258,1364,1474,1588,1706,1828,1921,2051,2185,2323,2465,2611,2761,2876,3034,3196,3362,3532,3706];return D.getSymbolSize=function(e){if(!e)throw new Error('"version" cannot be null or undefined');if(e<1||e>40)throw new Error('"version" should be in range from 1 to 40');return e*4+17},D.getSymbolTotalCodewords=function(e){return o[e]},D.getBCHDigit=function(i){let e=0;for(;i!==0;)e++,i>>>=1;return e},D.setToSJISFunction=function(e){if(typeof e!="function")throw new Error('"toSJISFunc" is not a valid function.');r=e},D.isKanjiModeEnabled=function(){return typeof r<"u"},D.toSJIS=function(e){return r(e)},D}var W={},Rt;function yt(){return Rt||(Rt=1,(function(r){r.L={bit:1},r.M={bit:0},r.Q={bit:3},r.H={bit:2};function o(i){if(typeof i!="string")throw new Error("Param is not a string");switch(i.toLowerCase()){case"l":case"low":return r.L;case"m":case"medium":return r.M;case"q":case"quartile":return r.Q;case"h":case"high":return r.H;default:throw new Error("Unknown EC Level: "+i)}}r.isValid=function(e){return e&&typeof e.bit<"u"&&e.bit>=0&&e.bit<4},r.from=function(e,t){if(r.isValid(e))return e;try{return o(e)}catch{return t}}})(W)),W}var Z,Pt;function ae(){if(Pt)return Z;Pt=1;function r(){this.buffer=[],this.length=0}return r.prototype={get:function(o){const i=Math.floor(o/8);return(this.buffer[i]>>>7-o%8&1)===1},put:function(o,i){for(let e=0;e<i;e++)this.putBit((o>>>i-e-1&1)===1)},getLengthInBits:function(){return this.length},putBit:function(o){const i=Math.floor(this.length/8);this.buffer.length<=i&&this.buffer.push(0),o&&(this.buffer[i]|=128>>>this.length%8),this.length++}},Z=r,Z}var X,It;function se(){if(It)return X;It=1;function r(o){if(!o||o<1)throw new Error("BitMatrix size must be defined and greater than 0");this.size=o,this.data=new Uint8Array(o*o),this.reservedBit=new Uint8Array(o*o)}return r.prototype.set=function(o,i,e,t){const n=o*this.size+i;this.data[n]=e,t&&(this.reservedBit[n]=!0)},r.prototype.get=function(o,i){return this.data[o*this.size+i]},r.prototype.xor=function(o,i,e){this.data[o*this.size+i]^=e},r.prototype.isReserved=function(o,i){return this.reservedBit[o*this.size+i]},X=r,X}var tt={},Tt;function ue(){return Tt||(Tt=1,(function(r){const o=_().getSymbolSize;r.getRowColCoords=function(e){if(e===1)return[];const t=Math.floor(e/7)+2,n=o(e),a=n===145?26:Math.ceil((n-13)/(2*t-2))*2,u=[n-7];for(let s=1;s<t-1;s++)u[s]=u[s-1]-a;return u.push(6),u.reverse()},r.getPositions=function(e){const t=[],n=r.getRowColCoords(e),a=n.length;for(let u=0;u<a;u++)for(let s=0;s<a;s++)u===0&&s===0||u===0&&s===a-1||u===a-1&&s===0||t.push([n[u],n[s]]);return t}})(tt)),tt}var et={},St;function ce(){if(St)return et;St=1;const r=_().getSymbolSize,o=7;return et.getPositions=function(e){const t=r(e);return[[0,0],[t-o,0],[0,t-o]]},et}var nt={},Mt;function le(){return Mt||(Mt=1,(function(r){r.Patterns={PATTERN000:0,PATTERN001:1,PATTERN010:2,PATTERN011:3,PATTERN100:4,PATTERN101:5,PATTERN110:6,PATTERN111:7};const o={N1:3,N2:3,N3:40,N4:10};r.isValid=function(t){return t!=null&&t!==""&&!isNaN(t)&&t>=0&&t<=7},r.from=function(t){return r.isValid(t)?parseInt(t,10):void 0},r.getPenaltyN1=function(t){const n=t.size;let a=0,u=0,s=0,l=null,f=null;for(let d=0;d<n;d++){u=s=0,l=f=null;for(let h=0;h<n;h++){let c=t.get(d,h);c===l?u++:(u>=5&&(a+=o.N1+(u-5)),l=c,u=1),c=t.get(h,d),c===f?s++:(s>=5&&(a+=o.N1+(s-5)),f=c,s=1)}u>=5&&(a+=o.N1+(u-5)),s>=5&&(a+=o.N1+(s-5))}return a},r.getPenaltyN2=function(t){const n=t.size;let a=0;for(let u=0;u<n-1;u++)for(let s=0;s<n-1;s++){const l=t.get(u,s)+t.get(u,s+1)+t.get(u+1,s)+t.get(u+1,s+1);(l===4||l===0)&&a++}return a*o.N2},r.getPenaltyN3=function(t){const n=t.size;let a=0,u=0,s=0;for(let l=0;l<n;l++){u=s=0;for(let f=0;f<n;f++)u=u<<1&2047|t.get(l,f),f>=10&&(u===1488||u===93)&&a++,s=s<<1&2047|t.get(f,l),f>=10&&(s===1488||s===93)&&a++}return a*o.N3},r.getPenaltyN4=function(t){let n=0;const a=t.data.length;for(let s=0;s<a;s++)n+=t.data[s];return Math.abs(Math.ceil(n*100/a/5)-10)*o.N4};function i(e,t,n){switch(e){case r.Patterns.PATTERN000:return(t+n)%2===0;case r.Patterns.PATTERN001:return t%2===0;case r.Patterns.PATTERN010:return n%3===0;case r.Patterns.PATTERN011:return(t+n)%3===0;case r.Patterns.PATTERN100:return(Math.floor(t/2)+Math.floor(n/3))%2===0;case r.Patterns.PATTERN101:return t*n%2+t*n%3===0;case r.Patterns.PATTERN110:return(t*n%2+t*n%3)%2===0;case r.Patterns.PATTERN111:return(t*n%3+(t+n)%2)%2===0;default:throw new Error("bad maskPattern:"+e)}}r.applyMask=function(t,n){const a=n.size;for(let u=0;u<a;u++)for(let s=0;s<a;s++)n.isReserved(s,u)||n.xor(s,u,i(t,s,u))},r.getBestMask=function(t,n){const a=Object.keys(r.Patterns).length;let u=0,s=1/0;for(let l=0;l<a;l++){n(l),r.applyMask(l,t);const f=r.getPenaltyN1(t)+r.getPenaltyN2(t)+r.getPenaltyN3(t)+r.getPenaltyN4(t);r.applyMask(l,t),f<s&&(s=f,u=l)}return u}})(nt)),nt}var J={},Nt;function Gt(){if(Nt)return J;Nt=1;const r=yt(),o=[1,1,1,1,1,1,1,1,1,1,2,2,1,2,2,4,1,2,4,4,2,4,4,4,2,4,6,5,2,4,6,6,2,5,8,8,4,5,8,8,4,5,8,11,4,8,10,11,4,9,12,16,4,9,16,16,6,10,12,18,6,10,17,16,6,11,16,19,6,13,18,21,7,14,21,25,8,16,20,25,8,17,23,25,9,17,23,34,9,18,25,30,10,20,27,32,12,21,29,35,12,23,34,37,12,25,34,40,13,26,35,42,14,28,38,45,15,29,40,48,16,31,43,51,17,33,45,54,18,35,48,57,19,37,51,60,19,38,53,63,20,40,56,66,21,43,59,70,22,45,62,74,24,47,65,77,25,49,68,81],i=[7,10,13,17,10,16,22,28,15,26,36,44,20,36,52,64,26,48,72,88,36,64,96,112,40,72,108,130,48,88,132,156,60,110,160,192,72,130,192,224,80,150,224,264,96,176,260,308,104,198,288,352,120,216,320,384,132,240,360,432,144,280,408,480,168,308,448,532,180,338,504,588,196,364,546,650,224,416,600,700,224,442,644,750,252,476,690,816,270,504,750,900,300,560,810,960,312,588,870,1050,336,644,952,1110,360,700,1020,1200,390,728,1050,1260,420,784,1140,1350,450,812,1200,1440,480,868,1290,1530,510,924,1350,1620,540,980,1440,1710,570,1036,1530,1800,570,1064,1590,1890,600,1120,1680,1980,630,1204,1770,2100,660,1260,1860,2220,720,1316,1950,2310,750,1372,2040,2430];return J.getBlocksCount=function(t,n){switch(n){case r.L:return o[(t-1)*4+0];case r.M:return o[(t-1)*4+1];case r.Q:return o[(t-1)*4+2];case r.H:return o[(t-1)*4+3];default:return}},J.getTotalCodewordsCount=function(t,n){switch(n){case r.L:return i[(t-1)*4+0];case r.M:return i[(t-1)*4+1];case r.Q:return i[(t-1)*4+2];case r.H:return i[(t-1)*4+3];default:return}},J}var rt={},V={},vt;function fe(){if(vt)return V;vt=1;const r=new Uint8Array(512),o=new Uint8Array(256);return(function(){let e=1;for(let t=0;t<255;t++)r[t]=e,o[e]=t,e<<=1,e&256&&(e^=285);for(let t=255;t<512;t++)r[t]=r[t-255]})(),V.log=function(e){if(e<1)throw new Error("log("+e+")");return o[e]},V.exp=function(e){return r[e]},V.mul=function(e,t){return e===0||t===0?0:r[o[e]+o[t]]},V}var kt;function de(){return kt||(kt=1,(function(r){const o=fe();r.mul=function(e,t){const n=new Uint8Array(e.length+t.length-1);for(let a=0;a<e.length;a++)for(let u=0;u<t.length;u++)n[a+u]^=o.mul(e[a],t[u]);return n},r.mod=function(e,t){let n=new Uint8Array(e);for(;n.length-t.length>=0;){const a=n[0];for(let s=0;s<t.length;s++)n[s]^=o.mul(t[s],a);let u=0;for(;u<n.length&&n[u]===0;)u++;n=n.slice(u)}return n},r.generateECPolynomial=function(e){let t=new Uint8Array([1]);for(let n=0;n<e;n++)t=r.mul(t,new Uint8Array([1,o.exp(n)]));return t}})(rt)),rt}var ot,Lt;function ge(){if(Lt)return ot;Lt=1;const r=de();function o(i){this.genPoly=void 0,this.degree=i,this.degree&&this.initialize(this.degree)}return o.prototype.initialize=function(e){this.degree=e,this.genPoly=r.generateECPolynomial(this.degree)},o.prototype.encode=function(e){if(!this.genPoly)throw new Error("Encoder not initialized");const t=new Uint8Array(e.length+this.degree);t.set(e);const n=r.mod(t,this.genPoly),a=this.degree-n.length;if(a>0){const u=new Uint8Array(this.degree);return u.set(n,a),u}return n},ot=o,ot}var it={},at={},st={},qt;function Wt(){return qt||(qt=1,st.isValid=function(o){return!isNaN(o)&&o>=1&&o<=40}),st}var v={},Dt;function Zt(){if(Dt)return v;Dt=1;const r="[0-9]+",o="[A-Z $%*+\\-./:]+";let i="(?:[u3000-u303F]|[u3040-u309F]|[u30A0-u30FF]|[uFF00-uFFEF]|[u4E00-u9FAF]|[u2605-u2606]|[u2190-u2195]|u203B|[u2010u2015u2018u2019u2025u2026u201Cu201Du2225u2260]|[u0391-u0451]|[u00A7u00A8u00B1u00B4u00D7u00F7])+";i=i.replace(/u/g,"\\u");const e="(?:(?![A-Z0-9 $%*+\\-./:]|"+i+`)(?:.|[\r
]))+`;v.KANJI=new RegExp(i,"g"),v.BYTE_KANJI=new RegExp("[^A-Z0-9 $%*+\\-./:]+","g"),v.BYTE=new RegExp(e,"g"),v.NUMERIC=new RegExp(r,"g"),v.ALPHANUMERIC=new RegExp(o,"g");const t=new RegExp("^"+i+"$"),n=new RegExp("^"+r+"$"),a=new RegExp("^[A-Z0-9 $%*+\\-./:]+$");return v.testKanji=function(s){return t.test(s)},v.testNumeric=function(s){return n.test(s)},v.testAlphanumeric=function(s){return a.test(s)},v}var Ut;function F(){return Ut||(Ut=1,(function(r){const o=Wt(),i=Zt();r.NUMERIC={id:"Numeric",bit:1,ccBits:[10,12,14]},r.ALPHANUMERIC={id:"Alphanumeric",bit:2,ccBits:[9,11,13]},r.BYTE={id:"Byte",bit:4,ccBits:[8,16,16]},r.KANJI={id:"Kanji",bit:8,ccBits:[8,10,12]},r.MIXED={bit:-1},r.getCharCountIndicator=function(n,a){if(!n.ccBits)throw new Error("Invalid mode: "+n);if(!o.isValid(a))throw new Error("Invalid version: "+a);return a>=1&&a<10?n.ccBits[0]:a<27?n.ccBits[1]:n.ccBits[2]},r.getBestModeForData=function(n){return i.testNumeric(n)?r.NUMERIC:i.testAlphanumeric(n)?r.ALPHANUMERIC:i.testKanji(n)?r.KANJI:r.BYTE},r.toString=function(n){if(n&&n.id)return n.id;throw new Error("Invalid mode")},r.isValid=function(n){return n&&n.bit&&n.ccBits};function e(t){if(typeof t!="string")throw new Error("Param is not a string");switch(t.toLowerCase()){case"numeric":return r.NUMERIC;case"alphanumeric":return r.ALPHANUMERIC;case"kanji":return r.KANJI;case"byte":return r.BYTE;default:throw new Error("Unknown mode: "+t)}}r.from=function(n,a){if(r.isValid(n))return n;try{return e(n)}catch{return a}}})(at)),at}var _t;function he(){return _t||(_t=1,(function(r){const o=_(),i=Gt(),e=yt(),t=F(),n=Wt(),a=7973,u=o.getBCHDigit(a);function s(h,c,I){for(let T=1;T<=40;T++)if(c<=r.getCapacity(T,I,h))return T}function l(h,c){return t.getCharCountIndicator(h,c)+4}function f(h,c){let I=0;return h.forEach(function(T){const M=l(T.mode,c);I+=M+T.getBitsLength()}),I}function d(h,c){for(let I=1;I<=40;I++)if(f(h,I)<=r.getCapacity(I,c,t.MIXED))return I}r.from=function(c,I){return n.isValid(c)?parseInt(c,10):I},r.getCapacity=function(c,I,T){if(!n.isValid(c))throw new Error("Invalid QR Code version");typeof T>"u"&&(T=t.BYTE);const M=o.getSymbolTotalCodewords(c),A=i.getTotalCodewordsCount(c,I),S=(M-A)*8;if(T===t.MIXED)return S;const R=S-l(T,c);switch(T){case t.NUMERIC:return Math.floor(R/10*3);case t.ALPHANUMERIC:return Math.floor(R/11*2);case t.KANJI:return Math.floor(R/13);case t.BYTE:default:return Math.floor(R/8)}},r.getBestVersionForData=function(c,I){let T;const M=e.from(I,e.M);if(Array.isArray(c)){if(c.length>1)return d(c,M);if(c.length===0)return 1;T=c[0]}else T=c;return s(T.mode,T.getLength(),M)},r.getEncodedBits=function(c){if(!n.isValid(c)||c<7)throw new Error("Invalid QR Code version");let I=c<<12;for(;o.getBCHDigit(I)-u>=0;)I^=a<<o.getBCHDigit(I)-u;return c<<12|I}})(it)),it}var ut={},Ft;function me(){if(Ft)return ut;Ft=1;const r=_(),o=1335,i=21522,e=r.getBCHDigit(o);return ut.getEncodedBits=function(n,a){const u=n.bit<<3|a;let s=u<<10;for(;r.getBCHDigit(s)-e>=0;)s^=o<<r.getBCHDigit(s)-e;return(u<<10|s)^i},ut}var ct={},lt,xt;function pe(){if(xt)return lt;xt=1;const r=F();function o(i){this.mode=r.NUMERIC,this.data=i.toString()}return o.getBitsLength=function(e){return 10*Math.floor(e/3)+(e%3?e%3*3+1:0)},o.prototype.getLength=function(){return this.data.length},o.prototype.getBitsLength=function(){return o.getBitsLength(this.data.length)},o.prototype.write=function(e){let t,n,a;for(t=0;t+3<=this.data.length;t+=3)n=this.data.substr(t,3),a=parseInt(n,10),e.put(a,10);const u=this.data.length-t;u>0&&(n=this.data.substr(t),a=parseInt(n,10),e.put(a,u*3+1))},lt=o,lt}var ft,zt;function we(){if(zt)return ft;zt=1;const r=F(),o=["0","1","2","3","4","5","6","7","8","9","A","B","C","D","E","F","G","H","I","J","K","L","M","N","O","P","Q","R","S","T","U","V","W","X","Y","Z"," ","$","%","*","+","-",".","/",":"];function i(e){this.mode=r.ALPHANUMERIC,this.data=e}return i.getBitsLength=function(t){return 11*Math.floor(t/2)+6*(t%2)},i.prototype.getLength=function(){return this.data.length},i.prototype.getBitsLength=function(){return i.getBitsLength(this.data.length)},i.prototype.write=function(t){let n;for(n=0;n+2<=this.data.length;n+=2){let a=o.indexOf(this.data[n])*45;a+=o.indexOf(this.data[n+1]),t.put(a,11)}this.data.length%2&&t.put(o.indexOf(this.data[n]),6)},ft=i,ft}var dt,Kt;function ye(){if(Kt)return dt;Kt=1;const r=F();function o(i){this.mode=r.BYTE,typeof i=="string"?this.data=new TextEncoder().encode(i):this.data=new Uint8Array(i)}return o.getBitsLength=function(e){return e*8},o.prototype.getLength=function(){return this.data.length},o.prototype.getBitsLength=function(){return o.getBitsLength(this.data.length)},o.prototype.write=function(i){for(let e=0,t=this.data.length;e<t;e++)i.put(this.data[e],8)},dt=o,dt}var gt,Vt;function Ce(){if(Vt)return gt;Vt=1;const r=F(),o=_();function i(e){this.mode=r.KANJI,this.data=e}return i.getBitsLength=function(t){return t*13},i.prototype.getLength=function(){return this.data.length},i.prototype.getBitsLength=function(){return i.getBitsLength(this.data.length)},i.prototype.write=function(e){let t;for(t=0;t<this.data.length;t++){let n=o.toSJIS(this.data[t]);if(n>=33088&&n<=40956)n-=33088;else if(n>=57408&&n<=60351)n-=49472;else throw new Error("Invalid SJIS character: "+this.data[t]+`
Make sure your charset is UTF-8`);n=(n>>>8&255)*192+(n&255),e.put(n,13)}},gt=i,gt}var ht={exports:{}},Ht;function Ee(){return Ht||(Ht=1,(function(r){var o={single_source_shortest_paths:function(i,e,t){var n={},a={};a[e]=0;var u=o.PriorityQueue.make();u.push(e,0);for(var s,l,f,d,h,c,I,T,M;!u.empty();){s=u.pop(),l=s.value,d=s.cost,h=i[l]||{};for(f in h)h.hasOwnProperty(f)&&(c=h[f],I=d+c,T=a[f],M=typeof a[f]>"u",(M||T>I)&&(a[f]=I,u.push(f,I),n[f]=l))}if(typeof t<"u"&&typeof a[t]>"u"){var A=["Could not find a path from ",e," to ",t,"."].join("");throw new Error(A)}return n},extract_shortest_path_from_predecessor_list:function(i,e){for(var t=[],n=e;n;)t.push(n),i[n],n=i[n];return t.reverse(),t},find_path:function(i,e,t){var n=o.single_source_shortest_paths(i,e,t);return o.extract_shortest_path_from_predecessor_list(n,t)},PriorityQueue:{make:function(i){var e=o.PriorityQueue,t={},n;i=i||{};for(n in e)e.hasOwnProperty(n)&&(t[n]=e[n]);return t.queue=[],t.sorter=i.sorter||e.default_sorter,t},default_sorter:function(i,e){return i.cost-e.cost},push:function(i,e){var t={value:i,cost:e};this.queue.push(t),this.queue.sort(this.sorter)},pop:function(){return this.queue.shift()},empty:function(){return this.queue.length===0}}};r.exports=o})(ht)),ht.exports}var Jt;function be(){return Jt||(Jt=1,(function(r){const o=F(),i=pe(),e=we(),t=ye(),n=Ce(),a=Zt(),u=_(),s=Ee();function l(A){return unescape(encodeURIComponent(A)).length}function f(A,S,R){const b=[];let N;for(;(N=A.exec(R))!==null;)b.push({data:N[0],index:N.index,mode:S,length:N[0].length});return b}function d(A){const S=f(a.NUMERIC,o.NUMERIC,A),R=f(a.ALPHANUMERIC,o.ALPHANUMERIC,A);let b,N;return u.isKanjiModeEnabled()?(b=f(a.BYTE,o.BYTE,A),N=f(a.KANJI,o.KANJI,A)):(b=f(a.BYTE_KANJI,o.BYTE,A),N=[]),S.concat(R,b,N).sort(function(C,y){return C.index-y.index}).map(function(C){return{data:C.data,mode:C.mode,length:C.length}})}function h(A,S){switch(S){case o.NUMERIC:return i.getBitsLength(A);case o.ALPHANUMERIC:return e.getBitsLength(A);case o.KANJI:return n.getBitsLength(A);case o.BYTE:return t.getBitsLength(A)}}function c(A){return A.reduce(function(S,R){const b=S.length-1>=0?S[S.length-1]:null;return b&&b.mode===R.mode?(S[S.length-1].data+=R.data,S):(S.push(R),S)},[])}function I(A){const S=[];for(let R=0;R<A.length;R++){const b=A[R];switch(b.mode){case o.NUMERIC:S.push([b,{data:b.data,mode:o.ALPHANUMERIC,length:b.length},{data:b.data,mode:o.BYTE,length:b.length}]);break;case o.ALPHANUMERIC:S.push([b,{data:b.data,mode:o.BYTE,length:b.length}]);break;case o.KANJI:S.push([b,{data:b.data,mode:o.BYTE,length:l(b.data)}]);break;case o.BYTE:S.push([{data:b.data,mode:o.BYTE,length:l(b.data)}])}}return S}function T(A,S){const R={},b={start:{}};let N=["start"];for(let m=0;m<A.length;m++){const C=A[m],y=[];for(let g=0;g<C.length;g++){const B=C[g],p=""+m+g;y.push(p),R[p]={node:B,lastCount:0},b[p]={};for(let E=0;E<N.length;E++){const w=N[E];R[w]&&R[w].node.mode===B.mode?(b[w][p]=h(R[w].lastCount+B.length,B.mode)-h(R[w].lastCount,B.mode),R[w].lastCount+=B.length):(R[w]&&(R[w].lastCount=B.length),b[w][p]=h(B.length,B.mode)+4+o.getCharCountIndicator(B.mode,S))}}N=y}for(let m=0;m<N.length;m++)b[N[m]].end=0;return{map:b,table:R}}function M(A,S){let R;const b=o.getBestModeForData(A);if(R=o.from(S,b),R!==o.BYTE&&R.bit<b.bit)throw new Error('"'+A+'" cannot be encoded with mode '+o.toString(R)+`.
 Suggested mode is: `+o.toString(b));switch(R===o.KANJI&&!u.isKanjiModeEnabled()&&(R=o.BYTE),R){case o.NUMERIC:return new i(A);case o.ALPHANUMERIC:return new e(A);case o.KANJI:return new n(A);case o.BYTE:return new t(A)}}r.fromArray=function(S){return S.reduce(function(R,b){return typeof b=="string"?R.push(M(b,null)):b.data&&R.push(M(b.data,b.mode)),R},[])},r.fromString=function(S,R){const b=d(S,u.isKanjiModeEnabled()),N=I(b),m=T(N,R),C=s.find_path(m.map,"start","end"),y=[];for(let g=1;g<C.length-1;g++)y.push(m.table[C[g]].node);return r.fromArray(c(y))},r.rawSplit=function(S){return r.fromArray(d(S,u.isKanjiModeEnabled()))}})(ct)),ct}var $t;function Be(){if($t)return G;$t=1;const r=_(),o=yt(),i=ae(),e=se(),t=ue(),n=ce(),a=le(),u=Gt(),s=ge(),l=he(),f=me(),d=F(),h=be();function c(m,C){const y=m.size,g=n.getPositions(C);for(let B=0;B<g.length;B++){const p=g[B][0],E=g[B][1];for(let w=-1;w<=7;w++)if(!(p+w<=-1||y<=p+w))for(let P=-1;P<=7;P++)E+P<=-1||y<=E+P||(w>=0&&w<=6&&(P===0||P===6)||P>=0&&P<=6&&(w===0||w===6)||w>=2&&w<=4&&P>=2&&P<=4?m.set(p+w,E+P,!0,!0):m.set(p+w,E+P,!1,!0))}}function I(m){const C=m.size;for(let y=8;y<C-8;y++){const g=y%2===0;m.set(y,6,g,!0),m.set(6,y,g,!0)}}function T(m,C){const y=t.getPositions(C);for(let g=0;g<y.length;g++){const B=y[g][0],p=y[g][1];for(let E=-2;E<=2;E++)for(let w=-2;w<=2;w++)E===-2||E===2||w===-2||w===2||E===0&&w===0?m.set(B+E,p+w,!0,!0):m.set(B+E,p+w,!1,!0)}}function M(m,C){const y=m.size,g=l.getEncodedBits(C);let B,p,E;for(let w=0;w<18;w++)B=Math.floor(w/3),p=w%3+y-8-3,E=(g>>w&1)===1,m.set(B,p,E,!0),m.set(p,B,E,!0)}function A(m,C,y){const g=m.size,B=f.getEncodedBits(C,y);let p,E;for(p=0;p<15;p++)E=(B>>p&1)===1,p<6?m.set(p,8,E,!0):p<8?m.set(p+1,8,E,!0):m.set(g-15+p,8,E,!0),p<8?m.set(8,g-p-1,E,!0):p<9?m.set(8,15-p-1+1,E,!0):m.set(8,15-p-1,E,!0);m.set(g-8,8,1,!0)}function S(m,C){const y=m.size;let g=-1,B=y-1,p=7,E=0;for(let w=y-1;w>0;w-=2)for(w===6&&w--;;){for(let P=0;P<2;P++)if(!m.isReserved(B,w-P)){let q=!1;E<C.length&&(q=(C[E]>>>p&1)===1),m.set(B,w-P,q),p--,p===-1&&(E++,p=7)}if(B+=g,B<0||y<=B){B-=g,g=-g;break}}}function R(m,C,y){const g=new i;y.forEach(function(P){g.put(P.mode.bit,4),g.put(P.getLength(),d.getCharCountIndicator(P.mode,m)),P.write(g)});const B=r.getSymbolTotalCodewords(m),p=u.getTotalCodewordsCount(m,C),E=(B-p)*8;for(g.getLengthInBits()+4<=E&&g.put(0,4);g.getLengthInBits()%8!==0;)g.putBit(0);const w=(E-g.getLengthInBits())/8;for(let P=0;P<w;P++)g.put(P%2?17:236,8);return b(g,m,C)}function b(m,C,y){const g=r.getSymbolTotalCodewords(C),B=u.getTotalCodewordsCount(C,y),p=g-B,E=u.getBlocksCount(C,y),w=g%E,P=E-w,q=Math.floor(g/E),K=Math.floor(p/E),ee=K+1,Ct=q-K,ne=new s(Ct);let $=0;const H=new Array(E),Et=new Array(E);let Y=0;const re=new Uint8Array(m.buffer);for(let x=0;x<E;x++){const O=x<P?K:ee;H[x]=re.slice($,$+O),Et[x]=ne.encode(H[x]),$+=O,Y=Math.max(Y,O)}const j=new Uint8Array(g);let bt=0,k,L;for(k=0;k<Y;k++)for(L=0;L<E;L++)k<H[L].length&&(j[bt++]=H[L][k]);for(k=0;k<Ct;k++)for(L=0;L<E;L++)j[bt++]=Et[L][k];return j}function N(m,C,y,g){let B;if(Array.isArray(m))B=h.fromArray(m);else if(typeof m=="string"){let q=C;if(!q){const K=h.rawSplit(m);q=l.getBestVersionForData(K,y)}B=h.fromString(m,q||40)}else throw new Error("Invalid data");const p=l.getBestVersionForData(B,y);if(!p)throw new Error("The amount of data is too big to be stored in a QR Code");if(!C)C=p;else if(C<p)throw new Error(`
The chosen QR Code version cannot contain this amount of data.
Minimum version required to store current data is: `+p+`.
`);const E=R(C,y,B),w=r.getSymbolSize(C),P=new e(w);return c(P,C),I(P),T(P,C),A(P,y,0),C>=7&&M(P,C),S(P,E),isNaN(g)&&(g=a.getBestMask(P,A.bind(null,P,y))),a.applyMask(g,P),A(P,y,g),{modules:P,version:C,errorCorrectionLevel:y,maskPattern:g,segments:B}}return G.create=function(C,y){if(typeof C>"u"||C==="")throw new Error("No input text");let g=o.M,B,p;return typeof y<"u"&&(g=o.from(y.errorCorrectionLevel,o.M),B=l.from(y.version),p=a.from(y.maskPattern),y.toSJISFunc&&r.setToSJISFunction(y.toSJISFunc)),N(C,B,g,p)},G}var mt={},pt={},Yt;function Xt(){return Yt||(Yt=1,(function(r){function o(i){if(typeof i=="number"&&(i=i.toString()),typeof i!="string")throw new Error("Color should be defined as hex string");let e=i.slice().replace("#","").split("");if(e.length<3||e.length===5||e.length>8)throw new Error("Invalid hex color: "+i);(e.length===3||e.length===4)&&(e=Array.prototype.concat.apply([],e.map(function(n){return[n,n]}))),e.length===6&&e.push("F","F");const t=parseInt(e.join(""),16);return{r:t>>24&255,g:t>>16&255,b:t>>8&255,a:t&255,hex:"#"+e.slice(0,6).join("")}}r.getOptions=function(e){e||(e={}),e.color||(e.color={});const t=typeof e.margin>"u"||e.margin===null||e.margin<0?4:e.margin,n=e.width&&e.width>=21?e.width:void 0,a=e.scale||4;return{width:n,scale:n?4:a,margin:t,color:{dark:o(e.color.dark||"#000000ff"),light:o(e.color.light||"#ffffffff")},type:e.type,rendererOpts:e.rendererOpts||{}}},r.getScale=function(e,t){return t.width&&t.width>=e+t.margin*2?t.width/(e+t.margin*2):t.scale},r.getImageWidth=function(e,t){const n=r.getScale(e,t);return Math.floor((e+t.margin*2)*n)},r.qrToImageData=function(e,t,n){const a=t.modules.size,u=t.modules.data,s=r.getScale(a,n),l=Math.floor((a+n.margin*2)*s),f=n.margin*s,d=[n.color.light,n.color.dark];for(let h=0;h<l;h++)for(let c=0;c<l;c++){let I=(h*l+c)*4,T=n.color.light;if(h>=f&&c>=f&&h<l-f&&c<l-f){const M=Math.floor((h-f)/s),A=Math.floor((c-f)/s);T=d[u[M*a+A]?1:0]}e[I++]=T.r,e[I++]=T.g,e[I++]=T.b,e[I]=T.a}}})(pt)),pt}var jt;function Ae(){return jt||(jt=1,(function(r){const o=Xt();function i(t,n,a){t.clearRect(0,0,n.width,n.height),n.style||(n.style={}),n.height=a,n.width=a,n.style.height=a+"px",n.style.width=a+"px"}function e(){try{return document.createElement("canvas")}catch{throw new Error("You need to specify a canvas element")}}r.render=function(n,a,u){let s=u,l=a;typeof s>"u"&&(!a||!a.getContext)&&(s=a,a=void 0),a||(l=e()),s=o.getOptions(s);const f=o.getImageWidth(n.modules.size,s),d=l.getContext("2d"),h=d.createImageData(f,f);return o.qrToImageData(h.data,n,s),i(d,l,f),d.putImageData(h,0,0),l},r.renderToDataURL=function(n,a,u){let s=u;typeof s>"u"&&(!a||!a.getContext)&&(s=a,a=void 0),s||(s={});const l=r.render(n,a,s),f=s.type||"image/png",d=s.rendererOpts||{};return l.toDataURL(f,d.quality)}})(mt)),mt}var wt={},Ot;function Re(){if(Ot)return wt;Ot=1;const r=Xt();function o(t,n){const a=t.a/255,u=n+'="'+t.hex+'"';return a<1?u+" "+n+'-opacity="'+a.toFixed(2).slice(1)+'"':u}function i(t,n,a){let u=t+n;return typeof a<"u"&&(u+=" "+a),u}function e(t,n,a){let u="",s=0,l=!1,f=0;for(let d=0;d<t.length;d++){const h=Math.floor(d%n),c=Math.floor(d/n);!h&&!l&&(l=!0),t[d]?(f++,d>0&&h>0&&t[d-1]||(u+=l?i("M",h+a,.5+c+a):i("m",s,0),s=0,l=!1),h+1<n&&t[d+1]||(u+=i("h",f),f=0)):s++}return u}return wt.render=function(n,a,u){const s=r.getOptions(a),l=n.modules.size,f=n.modules.data,d=l+s.margin*2,h=s.color.light.a?"<path "+o(s.color.light,"fill")+' d="M0 0h'+d+"v"+d+'H0z"/>':"",c="<path "+o(s.color.dark,"stroke")+' d="'+e(f,l,s.margin)+'"/>',I='viewBox="0 0 '+d+" "+d+'"',M='<svg xmlns="http://www.w3.org/2000/svg" '+(s.width?'width="'+s.width+'" height="'+s.width+'" ':"")+I+' shape-rendering="crispEdges">'+h+c+`</svg>
`;return typeof u=="function"&&u(null,M),M},wt}var Qt;function Pe(){if(Qt)return z;Qt=1;const r=ie(),o=Be(),i=Ae(),e=Re();function t(n,a,u,s,l){const f=[].slice.call(arguments,1),d=f.length,h=typeof f[d-1]=="function";if(!h&&!r())throw new Error("Callback required as last argument");if(h){if(d<2)throw new Error("Too few arguments provided");d===2?(l=u,u=a,a=s=void 0):d===3&&(a.getContext&&typeof l>"u"?(l=s,s=void 0):(l=s,s=u,u=a,a=void 0))}else{if(d<1)throw new Error("Too few arguments provided");return d===1?(u=a,a=s=void 0):d===2&&!a.getContext&&(s=u,u=a,a=void 0),new Promise(function(c,I){try{const T=o.create(u,s);c(n(T,a,s))}catch(T){I(T)}})}try{const c=o.create(u,s);l(null,n(c,a,s))}catch(c){l(c)}}return z.create=o.create,z.toCanvas=t.bind(null,i.render),z.toDataURL=t.bind(null,i.renderToDataURL),z.toString=t.bind(null,function(n,a,u){return e.render(n,u)}),z}var Ie=Pe();const te=oe(Ie),Ne=r=>r?/^https?:\/\//i.test(r)||typeof window>"u"?r:`${window.location.origin}${r}`:"",Te=async(r,o=640)=>r?te.toDataURL(r,{width:o,margin:2,errorCorrectionLevel:"M",color:{dark:"#0f172a",light:"#ffffff"}}):"",Se=async r=>r?te.toString(r,{type:"svg",margin:2,errorCorrectionLevel:"M",color:{dark:"#0f172a",light:"#ffffff"}}):"",ve=async({url:r,filename:o="qrcode-layanan-publik.png"})=>{if(!r||typeof document>"u")return;const i=await Te(r,960),e=document.createElement("a");e.href=i,e.download=o,document.body.appendChild(e),e.click(),document.body.removeChild(e)},U=r=>String(r??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#39;"),ke=async({title:r,subtitle:o,url:i,metaRows:e=[]})=>{if(!i||typeof document>"u")return;const t=await Se(i),n=window.location.origin||"",a=`${n}/storage/images/Kop_BKK_bandung.png`,u=`${n}/images/Kop_BKK_bandung.png`,s=(e||[]).filter(c=>c&&c.label&&c.value).map(c=>`<div class="meta-pill"><span class="meta-label">${U(c.label)}:</span> <strong>${U(c.value)}</strong></div>`).join(""),l=`<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Cetak QR Code - ${U(r||"Layanan Publik BKK Bandung")}</title>
  <style>
    @page { size: A4 portrait; margin: 14mm 16mm; }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif;
      color: #0f172a;
      background: #ffffff;
    }
    .poster {
      max-width: 178mm;
      margin: 0 auto;
      text-align: center;
    }
    .kop-wrap {
      width: 100%;
      border-bottom: 2.5px solid #005851;
      padding-bottom: 10px;
      margin-bottom: 18px;
    }
    .kop-wrap img {
      width: 100%;
      height: auto;
      display: block;
      margin: 0 auto;
    }
    .badge {
      display: inline-block;
      padding: 6px 14px;
      border-radius: 999px;
      background: #e6f7f5;
      color: #005851;
      border: 1px solid #99dfd6;
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      margin-bottom: 12px;
    }
    h1 {
      margin: 0 0 8px 0;
      font-size: 24px;
      line-height: 1.25;
      font-weight: 800;
      color: #004640;
    }
    .subtitle {
      margin: 0 auto 16px auto;
      max-width: 520px;
      font-size: 13px;
      line-height: 1.5;
      color: #475569;
    }
    .meta-row {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 8px;
      margin-bottom: 18px;
    }
    .meta-pill {
      display: inline-block;
      padding: 5px 12px;
      border-radius: 8px;
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      font-size: 11.5px;
      color: #1e293b;
    }
    .meta-label { color: #64748b; }
    .qr-card {
      display: inline-block;
      margin: 6px auto 16px auto;
      padding: 20px;
      border-radius: 20px;
      border: 2.5px solid #005851;
      background: #ffffff;
      box-shadow: 0 8px 24px rgba(0, 88, 81, 0.08);
    }
    .qr-svg {
      width: 270px;
      height: 270px;
      margin: 0 auto;
    }
    .qr-svg svg {
      width: 100%;
      height: 100%;
      display: block;
    }
    .scan-cta {
      margin-top: 12px;
      font-size: 13px;
      font-weight: 800;
      color: #005851;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }
    .instruction {
      margin: 0 auto 14px auto;
      max-width: 480px;
      font-size: 12.5px;
      color: #334155;
      line-height: 1.5;
    }
    .url-box {
      display: inline-block;
      max-width: 100%;
      padding: 8px 14px;
      border-radius: 10px;
      background: #f1f5f9;
      border: 1px solid #cbd5e1;
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 11.5px;
      color: #0f172a;
      word-break: break-all;
    }
    .footer {
      margin-top: 24px;
      padding-top: 10px;
      border-top: 1px dashed #cbd5e1;
      font-size: 10.5px;
      color: #64748b;
    }
  </style>
</head>
<body>
  <div class="poster">
    <div class="kop-wrap">
      <img id="kopImg" src="${U(a)}" alt="Kop Balai Kekarantinaan Kesehatan Kelas I Bandung" />
    </div>
    <div class="badge">Layanan Publik Tanpa Login &bull; Scan QR Code</div>
    <h1>${U(r||"Formulir Layanan Publik")}</h1>
    ${o?`<p class="subtitle">${U(o)}</p>`:""}
    ${s?`<div class="meta-row">${s}</div>`:""}
    <div class="qr-card">
      <div class="qr-svg">${t}</div>
      <div class="scan-cta">Scan Untuk Mengisi Formulir</div>
    </div>
    <p class="instruction">
      Arahkan kamera ponsel atau aplikasi pemindai QR ke kode di atas untuk membuka tautan formulir secara langsung.
    </p>
    <div class="url-box">${U(i)}</div>
    <div class="footer">
      Balai Kekarantinaan Kesehatan Kelas I Bandung &bull; Sistem Informasi SADAYA
    </div>
  </div>
  <script>
    (function () {
      var img = document.getElementById('kopImg');
      var printed = false;
      function triggerPrint() {
        if (printed) return;
        printed = true;
        window.focus();
        window.print();
      }
      if (img) {
        img.addEventListener('error', function () {
          if (!img.dataset.fallback) {
            img.dataset.fallback = '1';
            img.src = '${U(u)}';
          } else {
            triggerPrint();
          }
        });
        img.addEventListener('load', triggerPrint);
        if (img.complete && img.naturalWidth > 0) {
          triggerPrint();
        }
      }
      setTimeout(triggerPrint, 700);
    })();
  <\/script>
</body>
</html>`,f=document.getElementById("sadaya-qr-print-frame");f&&f.remove();const d=document.createElement("iframe");d.id="sadaya-qr-print-frame",d.style.position="fixed",d.style.right="0",d.style.bottom="0",d.style.width="0",d.style.height="0",d.style.border="0",d.setAttribute("aria-hidden","true"),document.body.appendChild(d);const h=d.contentWindow?.document;if(!h){d.remove();return}h.open(),h.write(l),h.close()};export{Ne as b,ve as d,Te as g,ke as p};
