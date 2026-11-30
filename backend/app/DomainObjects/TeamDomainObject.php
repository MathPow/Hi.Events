<?php

namespace HiEvents\DomainObjects;

use Illuminate\Support\Collection;

class TeamDomainObject extends Generated\TeamDomainObjectAbstract
{
    /** @var Collection<int, AttendeeDomainObject>|null */
    private ?Collection $members = null;

    private ?ProductDomainObject $product = null;

    /** @return Collection<int, AttendeeDomainObject> */
    public function getMembers(): Collection
    {
        return $this->members ?? collect();
    }

    public function setMembers(?Collection $members): self
    {
        $this->members = $members;

        return $this;
    }

    public function getProduct(): ?ProductDomainObject
    {
        return $this->product;
    }

    public function setProduct(?ProductDomainObject $product): self
    {
        $this->product = $product;

        return $this;
    }
}
