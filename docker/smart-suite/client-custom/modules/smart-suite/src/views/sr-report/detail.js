define('smart-suite:views/sr-report/detail', ['views/detail'], function (Dep) {

    return Dep.extend({

        setup: function () {
            Dep.prototype.setup.call(this);

            if (this.model && this.model.id && this.menu && this.menu.buttons) {
                this.menu.buttons.push({
                    label: 'Run Report',
                    name: 'runReport',
                    link: '#SrReport/runner?id=' + this.model.id
                });
            }
        },
    });
});
