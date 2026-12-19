import { mount } from '@vue/test-utils'
import { computed, ref } from 'vue'
import { beforeAll, describe, expect, it, vi } from 'vitest'
import BioRenderer from '../app/components/BioRenderer.vue'
import BioEditorFields from '../app/components/BioEditorFields.vue'
import { newBioDocument, themes, validateBio, whatsappUrl, urlSuggestion, contrastRatio } from '../app/utils/bio'

beforeAll(()=>{vi.stubGlobal('ref',ref);vi.stubGlobal('computed',computed)})
describe('bio documents and public renderer',()=>{
  it('validates documents and prevents unsafe navigation',()=>{
    const doc=newBioDocument()
    expect(validateBio(doc)).toBeNull()
    doc.blocks.push({id:crypto.randomUUID(),type:'link',order:0,visible:true,data:{title:'Website',url:'javascript:alert(1)'}})
    expect(validateBio(doc)).toContain('HTTP/HTTPS')
    expect(whatsappUrl('+880 1712-345678')).toBe('https://wa.me/8801712345678')
    expect(()=>whatsappUrl('https://evil.example')).toThrow()
    expect(urlSuggestion('https://youtube.com/@example')?.title).toBe('Youtube')
    expect(urlSuggestion('https://youtube.com.evil.example/')).toBeNull()
  })
  it('all preset themes meet text and button contrast',()=>{
    for(const t of Object.values(themes)){
      expect(contrastRatio(t.background,t.text)).toBeGreaterThanOrEqual(4.5)
      expect(contrastRatio(t.button,t.button_text)).toBeGreaterThanOrEqual(4.5)
    }
  })
  it('renders Bangla as text, respects ordering/visibility, and uses attributed actions',()=>{
    const doc=newBioDocument();doc.profile.name='ফাহিম';doc.profile.bio='<script>alert(1)</script>'
    doc.blocks=[{id:crypto.randomUUID(),type:'link',order:1,visible:true,data:{title:'Second',url:'https://example.com'}},{id:crypto.randomUUID(),type:'heading',order:0,visible:true,data:{text:'First'}},{id:crypto.randomUUID(),type:'text',order:2,visible:false,data:{text:'Hidden'}}]
    const w=mount(BioRenderer,{props:{document:doc,username:'fahim',apiBase:'https://api.247.bd/api/v1'}})
    expect(w.get('h1').text()).toBe('ফাহিম');expect(w.find('script').exists()).toBe(false)
    expect(w.text()).not.toContain('Hidden');expect(w.get('.bio-link').attributes('href')).toBe(`/@fahim/out/${doc.blocks[0]!.id}`)
    expect(w.get('.bio-blocks').element.firstElementChild?.tagName).toBe('H2')
  })
  it('preview has no tracking links or event ingestion',()=>{
    const doc=newBioDocument();doc.blocks.push({id:crypto.randomUUID(),type:'link',order:0,visible:true,data:{title:'Hello',url:'https://example.com'}})
    const w=mount(BioRenderer,{props:{document:doc,preview:true,apiBase:'https://api.247.bd/api/v1'}})
    expect(w.get('.bio-link').attributes('href')).toBeUndefined()
    expect(w.get('.bio-link').attributes('aria-disabled')).toBe('true')
  })
})
describe('bio content editor',()=>{
  it('only applies recognized platform title and icon after confirmation',async()=>{
    const doc=newBioDocument()
    doc.blocks.push({id:crypto.randomUUID(),type:'link',order:0,visible:true,data:{title:'My title',url:'https://youtube.com/@creator'}})
    const w=mount(BioEditorFields,{props:{modelValue:doc},global:{stubs:{BioSocialIcon:true}}})
    expect(doc.blocks[0]!.data.title).toBe('My title')
    expect(doc.blocks[0]!.data.platform).toBeUndefined()
    await w.get('[data-testid="bio-apply-suggestion"]').trigger('click')
    expect(doc.blocks[0]!.data.title).toBe('Youtube')
    expect(doc.blocks[0]!.data.platform).toBe('youtube')
  })
  it('edits profile, adds blocks, reorders with keyboard controls and confirms deletion',async()=>{
    const doc=newBioDocument();const w=mount(BioEditorFields,{props:{modelValue:doc}})
    await w.get('[data-testid="bio-name"]').setValue('Creator')
    await w.get('[data-testid="bio-bio"]').setValue('আমার লিংক')
    await w.findAll('button').find(b=>b.text()==='+ link')!.trigger('click')
    await w.findAll('button').find(b=>b.text()==='+ heading')!.trigger('click')
    expect(doc.blocks).toHaveLength(2);expect(doc.profile.name).toBe('Creator')
    const first=doc.blocks[0]!.id
    await w.findAll('[aria-label="Move block down"]')[0]!.trigger('click')
    expect(doc.blocks[1]!.id).toBe(first);expect(doc.blocks.map(b=>b.order)).toEqual([0,1])
    Object.defineProperty(window,'confirm',{configurable:true,value:vi.fn(()=>false)})
    await w.findAll('[aria-label="Delete block"]')[0]!.trigger('click');expect(doc.blocks).toHaveLength(2)
    Object.defineProperty(window,'confirm',{configurable:true,value:vi.fn(()=>true)})
    await w.findAll('[aria-label="Delete block"]')[0]!.trigger('click');expect(doc.blocks).toHaveLength(1)
  })
  it('adds social profiles and changes appearance without losing content',async()=>{
    const doc=newBioDocument();const w=mount(BioEditorFields,{props:{modelValue:doc,'onUpdate:modelValue':value=>{Object.assign(doc,value)}}})
    await w.findAll('button').find(b=>b.text()==='+ Add social')!.trigger('click');expect(doc.profile.socials).toHaveLength(1)
    await w.get('#bio-tab-appearance').trigger('click')
    await w.findAll('button').find(b=>b.text()==='business')!.trigger('click')
    expect(doc.appearance.theme).toBe('business');expect(doc.profile.socials).toHaveLength(1)
  })
})
