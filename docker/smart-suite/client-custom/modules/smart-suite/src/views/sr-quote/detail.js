define('smart-suite:views/sr-quote/detail', ['views/detail'], function (Dep) {

    return Dep.extend({

        setup: function () {
            Dep.prototype.setup.call(this);

            if (this.model && this.model.id && this.menu && this.menu.buttons) {
                this.menu.buttons.push({
                    label: 'AI Tools',
                    name: 'aiTools',
                    link: '#SrQuote/aiTools?id=' + this.model.id
                });
            }
        },
    });
});
