const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

function element(tag = 'div') {
  const item = {
    tag, children: [], value: '', textContent: '', className: '', hidden: false,
    classList: { toggle() {} },
    appendChild(child) { this.children.push(child); return child; },
    addEventListener(name, handler) { this[name] = handler; },
    querySelectorAll() { return []; },
  };
  return item;
}

test('管理员可用准确 ID 搜到初始 500 条之外的商品并选入白名单', async () => {
  const nodes = new Map();
  const get = id => {
    if (!nodes.has(id)) nodes.set(id, element());
    return nodes.get(id);
  };
  const requests = [];
  let saved = null;
  const fetch = async (url, options = {}) => {
    requests.push(url);
    let data;
    if (url.endsWith('/settings') && options.method === 'PUT') {
      saved = JSON.parse(options.body);
      data = { expired_groups: 0 };
    }
    else if (url.endsWith('/settings')) data = { settings: { normal_product_ids: [], subsidy_product_ids: [] } };
    else if (url.endsWith('/dashboard')) data = { dependency: { enabled: true }, economics: { plans: [] } };
    else if (url.includes('/products?keywords=1')) data = { list: [{ id: 1, name: '首个可售商品', pay_type: 'onetime', hidden: 0, price: '100.00' }] };
    else if (url.endsWith('/products')) data = { list: Array.from({ length: 500 }, (_, n) => ({ id: n + 2, name: '商品' + (n + 2), pay_type: 'onetime', hidden: 0, price: '100.00' })) };
    else throw new Error('unexpected request: ' + url);
    return { text: async () => JSON.stringify({ status: 200, data }) };
  };
  const document = { getElementById: get, createElement: element };
  const context = {
    document, fetch, window: { location: { pathname: '/admin/plugin/1/index.htm' }, confirm: () => true },
    localStorage: { getItem: () => '' }, clearTimeout, setTimeout,
  };
  const source = fs.readFileSync(path.join(__dirname, '../public/group-buy-admin.js'), 'utf8');
  vm.runInNewContext(source, context, { filename: 'group-buy-admin.js' });
  await new Promise(resolve => setImmediate(resolve));
  get('cgb-normal-search').value = '1';
  get('cgb-normal-search').oninput();
  await new Promise(resolve => setTimeout(resolve, 350));
  assert.ok(requests.some(url => url.includes('/products?keywords=1')), '旧商品应通过服务端查询');
  const options = get('cgb-normal-products').children;
  const old = options.find(option => option.children.some(child => child.children.some(x => x.textContent === '首个可售商品')));
  assert.ok(old, '结果应显示准确旧商品');
  const checkbox = old.children.find(child => child.tag === 'input');
  assert.ok(checkbox && !checkbox.disabled, '商品可选');
  checkbox.checked = true;
  checkbox.onchange();
  get('cgb-normal-search').value = '';
  get('cgb-normal-search').oninput();
  get('cgb-settings-form').submit({ preventDefault() {} });
  await new Promise(resolve => setImmediate(resolve));
  assert.deepEqual(saved.normal_product_ids, [1], '搜索选择的旧商品须进入保存数据');
});

test('已选商品后来隐藏时，管理员仍可移出白名单', async () => {
  const nodes = new Map();
  const get = id => {
    if (!nodes.has(id)) nodes.set(id, element());
    return nodes.get(id);
  };
  let saved = null;
  const fetch = async (url, options = {}) => {
    let data;
    if (url.endsWith('/settings') && options.method === 'PUT') {
      saved = JSON.parse(options.body);
      data = {};
    } else if (url.endsWith('/settings')) {
      data = { settings: { normal_product_ids: [1], subsidy_product_ids: [] } };
    } else if (url.endsWith('/products')) {
      data = { list: [{ id: 1, name: '后来隐藏', hidden: 1, pay_type: 'onetime', price: '100.00' }] };
    } else if (url.endsWith('/dashboard')) {
      data = { dependency: { enabled: true }, economics: { plans: [] } };
    } else throw new Error('unexpected request: ' + url);
    return { text: async () => JSON.stringify({ status: 200, data }) };
  };
  const context = {
    document: { getElementById: get, createElement: element }, fetch,
    window: { location: { pathname: '/admin/plugin/1/index.htm' }, confirm: () => true },
    localStorage: { getItem: () => '' }, clearTimeout, setTimeout,
  };
  vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../public/group-buy-admin.js'), 'utf8'), context);
  await new Promise(resolve => setImmediate(resolve));
  const option = get('cgb-normal-products').children.find(item => item.children.some(child => child.tag === 'input' && child.checked));
  assert.ok(option, '已选隐藏商品仍应显示');
  const checkbox = option.children.find(child => child.tag === 'input');
  assert.equal(checkbox.disabled, false, '已选隐藏商品须允许取消');
  checkbox.checked = false;
  checkbox.onchange();
  assert.equal(checkbox.disabled, true, '取消后不可再次选入隐藏商品');
  get('cgb-settings-form').submit({ preventDefault() {} });
  await new Promise(resolve => setImmediate(resolve));
  assert.deepEqual(saved.normal_product_ids, []);
});
