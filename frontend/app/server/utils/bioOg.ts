import satori from 'satori'
import { Resvg } from '@resvg/resvg-js'
import type { PublicBio } from '../../types/bio'
import { bioPathname } from '../../utils/bioRouting'

export default defineEventHandler(async (event) => {
  const match = bioPathname(getRequestURL(event)).match(/^\/@([a-zA-Z0-9_-]{3,30})\/og\.png$/)
  if (!match) throw createError({statusCode:404})
  const config=useRuntimeConfig(event)
  let page: PublicBio
  try {page=(await $fetch<{data:PublicBio}>(`public/bio-pages/${match[1]}`,{baseURL:config.apiBase})).data}
  catch {throw createError({statusCode:404,statusMessage:'Page unavailable'})}
  const fontData=await Promise.all(['latin.woff','bengali.woff'].map(name=>useStorage('assets:server').getItemRaw<Buffer>(`bio-fonts/${name}`)))
  if(fontData.some(data=>!data)) throw createError({statusCode:503,statusMessage:'Sharing image fonts unavailable'})
  let avatar: string | null=null
  if(page.document.profile.avatar){
    const file=page.document.profile.avatar.split('/').pop()!
    if(/^[a-f0-9-]{36}\.webp$/.test(file)){
      try{const image=await $fetch<ArrayBuffer>(`public/bio-avatars/${file}?format=png`,{baseURL:config.apiBase,responseType:'arrayBuffer'});avatar=`data:image/png;base64,${Buffer.from(image).toString('base64')}`}catch{/* Use initials if a previously uploaded file is unavailable. */}
    }
  }
  const a=page.document.appearance
  const svg=await satori({type:'div',props:{style:{display:'flex',width:'100%',height:'100%',background:a.background,color:a.text,fontFamily:'Bengali, Latin',padding:70,alignItems:'center',gap:44},children:[
    avatar?{type:'img',props:{src:avatar,width:170,height:170,style:{borderRadius:85,objectFit:'cover'}}}:{type:'div',props:{style:{display:'flex',alignItems:'center',justifyContent:'center',width:170,height:170,borderRadius:85,background:a.button,color:a.button_text,fontSize:68},children:page.document.profile.name.slice(0,1)}},
    {type:'div',props:{style:{display:'flex',flexDirection:'column',flex:1,gap:20},children:[{type:'div',props:{style:{fontSize:54},children:page.document.profile.name}},{type:'div',props:{style:{fontSize:26},children:page.document.profile.bio}},{type:'div',props:{style:{fontSize:25,color:a.accent,marginTop:25},children:`247.bd/@${page.username}`}}]}}
  ]}},{width:1200,height:630,fonts:fontData.map((data,i)=>({name:i===0?'Latin':'Bengali',data:data!,weight:400 as const,style:'normal' as const}))})
  const png=new Resvg(svg).render().asPng()
  setResponseHeader(event,'Content-Type','image/png')
  setResponseHeader(event,'Cache-Control','no-store')
  return Buffer.from(png)
})
