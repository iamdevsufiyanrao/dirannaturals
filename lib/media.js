function jpegDimensions(buffer){let offset=2;while(offset<buffer.length){if(buffer[offset]!==0xff){offset++;continue;}const marker=buffer[offset+1];const length=buffer.readUInt16BE(offset+2);if([0xc0,0xc1,0xc2,0xc3,0xc5,0xc6,0xc7,0xc9,0xca,0xcb,0xcd,0xce,0xcf].includes(marker))return {width:buffer.readUInt16BE(offset+7),height:buffer.readUInt16BE(offset+5)};offset+=2+length;}throw new Error('Could not read JPEG dimensions.');}

function imageDimensions(buffer,mime){
  if(mime==='image/png'&&buffer.length>=24)return {width:buffer.readUInt32BE(16),height:buffer.readUInt32BE(20)};
  if(mime==='image/gif'&&buffer.length>=10)return {width:buffer.readUInt16LE(6),height:buffer.readUInt16LE(8)};
  if(mime==='image/jpeg')return jpegDimensions(buffer);
  if(mime==='image/webp'&&buffer.toString('ascii',0,4)==='RIFF'){
    const type=buffer.toString('ascii',12,16);
    if(type==='VP8X')return {width:1+buffer.readUIntLE(24,3),height:1+buffer.readUIntLE(27,3)};
    if(type==='VP8 '&&buffer.length>=30)return {width:buffer.readUInt16LE(26)&0x3fff,height:buffer.readUInt16LE(28)&0x3fff};
    if(type==='VP8L'&&buffer.length>=25){const bits=buffer.readUInt32LE(21);return {width:(bits&0x3fff)+1,height:((bits>>14)&0x3fff)+1};}
  }
  throw new Error('Could not read image dimensions.');
}

const rules={
  hero:{width:965,height:850,label:'Hero images must be exactly 965 × 850 px.'},
  article:{ratio:1.5,minWidth:600,minHeight:400,label:'Article images must be at least 600 × 400 px with a 3:2 ratio.'},
  promo:{ratio:4/3,minWidth:600,minHeight:450,label:'Promotion images must be at least 600 × 450 px with a 4:3 ratio.'},
  product:{minWidth:400,minHeight:400,label:'Product images must be at least 400 × 400 px.'},
  category:{minWidth:600,minHeight:400,label:'Category images must be at least 600 × 400 px.'}
};

function validateDimensions(dimensions,purpose='general'){
  const rule=rules[purpose];if(!rule)return;
  if(rule.width&&(dimensions.width!==rule.width||dimensions.height!==rule.height))throw new Error(rule.label);
  if(rule.minWidth&&(dimensions.width<rule.minWidth||dimensions.height<rule.minHeight))throw new Error(rule.label);
  if(rule.ratio&&Math.abs(dimensions.width/dimensions.height-rule.ratio)>.03)throw new Error(rule.label);
}

module.exports={imageDimensions,validateDimensions,rules};
